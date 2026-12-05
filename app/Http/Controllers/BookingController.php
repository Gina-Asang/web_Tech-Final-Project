<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\PlatformNotification;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class BookingController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $userId = $user->id;

        // A provider sees only bookings for services they own. A customer sees
        // only requests they submitted; neither role can enumerate the other's records.
        $requestsQuery = Booking::with(['service', 'customer', 'provider', 'statusHistory.changedBy']);
        if ($user->offersServices()) {
            $requestsQuery->where('provider_id', $userId)
                ->whereHas('service', fn ($query) => $query->where('user_id', $userId));
        } else {
            $requestsQuery->where('customer_id', $userId);
        }

        $requests = $requestsQuery
            ->latest()
            ->paginate(12);

        return view('bookings.index', compact('requests'));
    }

    public function create(Service $service)
    {
        // Providers use this workspace to receive requests, not to book listings
        // from the public marketplace. This also blocks manually entered URLs.
        abort_if(auth()->user()->offersServices(), 403, 'Service providers cannot request marketplace services.');
        abort_unless($service->status === 'active' && $service->category()->active()->exists(), 404);
        abort_if($service->user_id === auth()->id(), 403, 'You cannot request your own service.');

        return view('bookings.create', compact('service'));
    }

    public function store(Request $request, Service $service)
    {
        // Do the same role check on the write endpoint; hiding the request button
        // would not prevent a provider from submitting a forged POST request.
        abort_if(auth()->user()->offersServices(), 403, 'Service providers cannot request marketplace services.');
        abort_unless($service->status === 'active' && $service->category()->active()->exists(), 404);
        abort_if($service->user_id === auth()->id(), 403);

        $validated = $request->validate([
            'requested_at' => ['required', 'date', 'after:now'],
            'location' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'reference_image' => [
                'nullable',
                'file',
                'image',
                'extensions:jpg,jpeg,png,webp',
                'mimes:jpg,jpeg,png,webp',
                'mimetypes:image/jpeg,image/png,image/webp',
                'max:5120',
            ],
        ]);

        $referenceImage = $request->file('reference_image');
        $referencePath = null;

        try {
            if ($referenceImage) {
                $referencePath = $referenceImage->storeAs(
                    'booking-references',
                    Str::uuid() . '.' . $referenceImage->extension(),
                    'local'
                );

                if (! $referencePath) {
                    throw new RuntimeException('The booking reference image could not be stored.');
                }
            }

            $booking = DB::transaction(function () use ($validated, $service, $referencePath) {
                $booking = Booking::create([
                    'customer_id' => auth()->id(),
                    'provider_id' => $service->user_id,
                    'service_id' => $service->id,
                    'requested_at' => $validated['requested_at'],
                    'location' => $validated['location'],
                    'description' => $validated['description'] ?? null,
                    'reference_image' => $referencePath,
                    'status' => 'pending',
                ]);

                BookingStatusHistory::create([
                    'booking_id' => $booking->id,
                    'changed_by' => auth()->id(),
                    'old_status' => null,
                    'new_status' => 'pending',
                ]);

                PlatformNotification::create([
                    'user_id' => $service->user_id,
                    'title' => 'New service request',
                    'message' => auth()->user()->name . ' requested "' . $service->title . '".',
                    'link' => route('bookings.index'),
                ]);

                return $booking;
            });
        } catch (Throwable $exception) {
            if ($referencePath) {
                Storage::disk('local')->delete($referencePath);
            }

            throw $exception;
        }

        return redirect()->route('bookings.index')->with('success', 'Your request has been sent. It is pending until the provider responds.');
    }

    public function updateStatus(Request $request, Booking $booking)
    {
        $status = $request->validate([
            'status' => ['required', 'in:accepted,rejected,cancelled,completed'],
        ])['status'];

        DB::transaction(function () use ($booking, $status) {
            // Lock the row so concurrent requests cannot both approve an outdated status.
            $booking = Booking::with('service')->lockForUpdate()->findOrFail($booking->id);
            $userId = auth()->id();
            $isProvider = auth()->user()->offersServices()
                && (int) $booking->provider_id === (int) $userId
                && (int) $booking->service->user_id === (int) $userId;
            $isCustomer = ! auth()->user()->offersServices()
                && (int) $booking->customer_id === (int) $userId;
            abort_unless($isProvider || $isCustomer, 403);

            $allowed = [
                'pending' => $isProvider ? ['accepted', 'rejected'] : ['cancelled'],
                'accepted' => $isProvider ? ['completed'] : ['cancelled'],
            ];
            abort_unless(in_array($status, $allowed[$booking->status] ?? [], true), 422, 'That status change is not allowed.');

            $oldStatus = $booking->status;
            $booking->status = $status;
            if ($status === 'accepted') {
                $booking->accepted_at = now();
            }
            if ($status === 'completed') {
                $booking->completed_at = now();
            }
            $booking->save();

            BookingStatusHistory::create([
                'booking_id' => $booking->id,
                'changed_by' => $userId,
                'old_status' => $oldStatus,
                'new_status' => $status,
            ]);

            PlatformNotification::create([
                'user_id' => $isProvider ? $booking->customer_id : $booking->provider_id,
                'title' => 'Booking status updated',
                'message' => 'Your request for "' . $booking->service->title . '" is now ' . ucfirst($status) . '.',
                'link' => route('bookings.index'),
            ]);
        });

        return redirect()->route('bookings.index')->with('success', 'Booking status updated.');
    }

    /**
     * Deliver a booking reference image only to the customer or provider involved.
     */
    public function referenceImage(Booking $booking)
    {
        $user = auth()->user();
        $isCustomer = (int) $booking->customer_id === (int) $user->id;
        $isProvider = $user->offersServices()
            && (int) $booking->provider_id === (int) $user->id
            && (int) $booking->service()->where('user_id', $user->id)->value('user_id') === (int) $user->id;

        abort_unless($isCustomer || $isProvider, 403);
        abort_unless($booking->reference_image, 404);

        $disk = Storage::disk('local')->exists($booking->reference_image) ? 'local' : 'public';
        abort_unless(Storage::disk($disk)->exists($booking->reference_image), 404);
        $extension = pathinfo($booking->reference_image, PATHINFO_EXTENSION);

        return Storage::disk($disk)->response(
            $booking->reference_image,
            'booking-reference-' . $booking->id . ($extension ? '.' . $extension : ''),
            ['Cache-Control' => 'private, no-store'],
            'inline'
        );
    }
}

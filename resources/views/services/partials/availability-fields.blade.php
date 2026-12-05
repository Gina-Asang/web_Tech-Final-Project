<fieldset class="mb-4">
    <legend class="h6 fw-semibold text-navy">Weekly availability</legend>
    <p class="form-text">Choose at least one day and a time window when customers may request this service.</p>

    @if (! empty($availabilitySchedule['legacy']))
        <div class="alert alert-info py-2 small" role="status">
            Existing availability: <strong>{{ $availabilitySchedule['legacy'] }}</strong>.
            Select the matching days and hours below to save it in the new structured format.
        </div>
    @endif

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="row row-cols-2 row-cols-sm-4 g-2">
                @php($selectedDays = (array) old('availability_days', $availabilitySchedule['days']))
                @foreach (\App\Models\Service::AVAILABILITY_DAYS as $value => $label)
                    <div class="col">
                        <label class="form-check border rounded-3 p-2 ps-5 h-100" for="availability_day_{{ $value }}">
                            <input class="form-check-input @error('availability_days') is-invalid @enderror"
                                   type="checkbox" name="availability_days[]" id="availability_day_{{ $value }}"
                                   value="{{ $value }}" @checked(in_array($value, $selectedDays, true))>
                            <span class="form-check-label">{{ $label }}</span>
                        </label>
                    </div>
                @endforeach
            </div>
            @if ($errors->has('availability_days') || $errors->has('availability_days.*'))
                <div class="text-danger small mt-1" role="alert">
                    {{ $errors->first('availability_days') ?: $errors->first('availability_days.*') }}
                </div>
            @endif
        </div>

        <div class="col-sm-6 col-lg-2">
            <label for="availability_start" class="form-label">Start time</label>
            <input type="time" id="availability_start" name="availability_start"
                   class="form-control @error('availability_start') is-invalid @enderror"
                   value="{{ old('availability_start', $availabilitySchedule['start_time']) }}" required>
            @error('availability_start')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="col-sm-6 col-lg-3">
            <label for="availability_end" class="form-label">End time</label>
            <input type="time" id="availability_end" name="availability_end"
                   class="form-control @error('availability_end') is-invalid @enderror"
                   value="{{ old('availability_end', $availabilitySchedule['end_time']) }}" required>
            @error('availability_end')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>
</fieldset>

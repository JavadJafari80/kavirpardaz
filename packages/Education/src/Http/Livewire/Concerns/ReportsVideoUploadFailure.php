<?php

namespace Packages\Education\Http\Livewire\Concerns;

use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

trait ReportsVideoUploadFailure
{
    public string $uploadError = '';

    public function _uploadErrored($name, $errorsInJson, $isMultiple): void
    {
        $this->uploadError = $this->videoUploadErrorMessage(is_string($errorsInJson) ? $errorsInJson : null);

        throw ValidationException::withMessages([$name => $this->uploadError]);
    }

    protected function rejectIfUploadFailed(string $property): bool
    {
        if ($this->uploadError === '' || $this->{$property}) {
            return false;
        }

        $this->addError($property, $this->uploadError);

        return true;
    }

    protected function videoUploadErrorMessage(?string $errorsInJson): string
    {
        if ($errorsInJson === null || $errorsInJson === '' || $errorsInJson === 'null') {
            return education_upload_failed_message();
        }

        $decoded = json_decode($errorsInJson, true);
        $text = is_array($decoded['errors'] ?? null)
            ? implode(' ', Arr::flatten($decoded['errors']))
            : '';
        $lower = strtolower($text);
        if ($text === '' || str_contains($text, 'کیلوبایت') || str_contains($lower, 'kilobyte') || str_contains($lower, 'greater than')) {
            return education_upload_too_large_message();
        }

        return $text;
    }
}

@component('mail::message')
# Onboarding Documents Submitted

{{ trim("{$application->first_name} {$application->last_name}") }} has submitted all of their onboarding
documents and their SIN for **{{ $application->position_applied }}**.

@component('mail::table')
| | |
|:--|:--|
| **Candidate** | {{ trim("{$application->first_name} {$application->last_name}") }} |
| **Email** | {{ $application->email }} |
| **Position** | {{ $application->position_applied }} |
| **Reference** | {{ $application->reference_number }} |
| **Submitted** | {{ now()->format('l, j F Y \a\t g:i A') }} |
| **SIN** | On file |
@endcomponent

@if (count($documents) > 0)
**Documents submitted**

@foreach ($documents as $document)
- {{ $document }}
@endforeach
@endif

Review the documents, then hire the candidate to open their full portal.

@component('mail::button', ['url' => route('admin.applications.show', $application)])
View the Submitted Documents
@endcomponent

Thanks,<br>
{{ config('cats.name') }}
@endcomponent

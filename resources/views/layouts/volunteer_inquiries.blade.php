@extends('layouts.dashboard')

@section('content')
<style>
    .inquiry-table { width: 100%; min-width: 980px; table-layout: fixed; border-collapse: collapse; margin-top: 20px; }
    .inquiry-table th, .inquiry-table td { border: 1px solid #ddd; padding: 10px; text-align: left; vertical-align: top; overflow-wrap: anywhere; }
    .inquiry-table th { background: #0f9d94; color: white; }
    .inquiry-table a { color: #006f68; }
    .inquiry-table a.btn-action,
    .inquiry-table a.btn-action:hover,
    .inquiry-table a.btn-action:focus,
    .inquiry-table a.btn-action:focus-visible { color: #fff; }
    .inquiry-table a.btn-action:focus-visible { outline: 2px solid #0f766e; outline-offset: 2px; }
    .inquiry-photo { width: 60px; height: 60px; object-fit: cover; border-radius: 6px; }
    .btn-danger { background: #dc3545; color: white; border: 0; padding: 6px 10px; border-radius: 6px; cursor: pointer; }
    .inquiry-actions { display: flex; flex-direction: column; align-items: flex-start; gap: 7px; min-width: 145px; }
    .inquiry-actions form { margin: 0; }
</style>

<h2>Volunteer Inquiries</h2>

<form method="GET" action="{{ route('dashboard.volunteer_inquiries') }}" style="margin:15px 0;">
    <input type="text" name="search" value="{{ request('search') }}"
           placeholder="Search name, mobile or email" style="padding:8px;width:280px;">
    <button type="submit" class="btn-action">Search</button>
    <a href="{{ route('dashboard.volunteer_inquiries') }}" class="btn-action">Reset</a>
</form>

@if($inquiries->isEmpty())
    <p>No volunteer inquiries found.</p>
@else
    <div style="overflow-x:auto;">
        <table class="inquiry-table">
            <thead>
                <tr>
                    <th style="width:80px;">Image</th>
                    <th style="width:150px;">Applicant</th>
                    <th style="width:190px;">Contact</th>
                    <th style="width:200px;">Address</th>
                    <th style="width:150px;">Documents</th>
                    <th style="width:100px;">Date</th>
                    <th style="width:170px;">Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach($inquiries as $inquiry)
                    <tr>
                        <td>
                            <a href="{{ route('dashboard.volunteer_inquiries.document', [$inquiry->id, 'photo']) }}" target="_blank" rel="noopener">
                                <img class="inquiry-photo" src="{{ route('dashboard.volunteer_inquiries.document', [$inquiry->id, 'photo']) }}" alt="{{ $inquiry->name }}">
                            </a>
                        </td>
                        <td>{{ $inquiry->name }}</td>
                        <td>
                            {{ $inquiry->mobile_no }}<br>
                            {{ $inquiry->alt_mobile_no ?: 'No alternate number' }}<br>
                            {{ $inquiry->email }}
                        </td>
                        <td>{{ $inquiry->address }}<br>{{ $inquiry->pin_code }}</td>
                        <td>
                            <a href="{{ route('dashboard.volunteer_inquiries.document', [$inquiry->id, 'aadhar-front']) }}">Aadhaar front</a><br>
                            @if($inquiry->aadhar_back_path)
                                <a href="{{ route('dashboard.volunteer_inquiries.document', [$inquiry->id, 'aadhar-back']) }}">Aadhaar back</a><br>
                            @endif
                            <a href="{{ route('dashboard.volunteer_inquiries.document', [$inquiry->id, 'pan']) }}">PAN</a>
                        </td>
                        <td>{{ $inquiry->created_at->format('d-m-Y') }}</td>
                        <td class="inquiry-actions">
                            @if($inquiry->profilePhotoDisk())
                                <a class="btn-action" href="{{ route('dashboard.volunteer_inquiries.profile_photo', $inquiry->id) }}">Download profile photo</a>
                            @endif
                            <a class="btn-action" href="{{ route('dashboard.volunteer_inquiries.download', $inquiry->id) }}">Download PDF</a>
                            <form action="{{ route('dashboard.volunteer_inquiries.delete', $inquiry->id) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-danger" onclick="return confirm('Delete this inquiry?')">Delete</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div style="margin-top:20px;">{{ $inquiries->links() }}</div>
@endif
@endsection

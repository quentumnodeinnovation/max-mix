@extends('layouts.app')

@section('title', 'Edit ' . $user->name)
@section('breadcrumb', 'Users / Edit')
@section('page_title', 'Edit User Account')

@section('sub_header')
    <section class="profile-sub-toolbar" aria-label="Edit User Toolbar">
        <div class="profile-toolbar-container">
            <div class="profile-toolbar-left">
                <h1 class="profile-toolbar-title">Edit {{ $user->name }}</h1>
            </div>

            <div class="profile-toolbar-right">
                <a href="{{ route('users.index') }}" class="btn btn-outline btn-sm">
                    &larr; Back to Directory
                </a>
                <button type="submit" form="userForm" class="btn btn-primary btn-sm">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
                        <polyline points="17 21 17 13 7 13 7 21"/>
                        <polyline points="7 3 7 8 15 8"/>
                    </svg>
                    <span>Save Changes</span>
                </button>
            </div>
        </div>
    </section>
@endsection

@section('content')
    <form method="POST" action="{{ route('users.update', $user) }}" enctype="multipart/form-data" id="userForm" novalidate>
        @csrf
        @method('PUT')
        @include('users._form', [
            'submitLabel' => 'Save Changes',
            'isSelf' => auth()->id() === $user->id,
        ])
    </form>
@endsection

@extends('layouts.app')

@section('title', 'Add New User / Distributor')
@section('breadcrumb', 'Users / Create')
@section('page_title', 'Add New User / Distributor')

@section('sub_header')
    <section class="profile-sub-toolbar" aria-label="Create User Toolbar">
        <div class="profile-toolbar-container">
            <div class="profile-toolbar-left">
                <h1 class="profile-toolbar-title">Add New User</h1>
            </div>

            <div class="profile-toolbar-right">
                <a href="{{ route('users.index') }}" class="btn btn-outline btn-sm">
                    &larr; Back to Directory
                </a>
                <button type="button" class="btn btn-outline btn-sm" onclick="triggerManualDraftSave()" title="Save application draft locally">
                    💾 Save Draft
                </button>
            </div>
        </div>
    </section>
@endsection

@section('content')
    <form method="POST" action="{{ route('users.store') }}" enctype="multipart/form-data" id="userForm" novalidate>
        @csrf
        @include('users._form', ['submitLabel' => 'Create User', 'isSelf' => false])
    </form>
@endsection

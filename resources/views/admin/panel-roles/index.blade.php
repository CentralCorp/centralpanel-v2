@extends('layouts.admin')

@section('title', __('messages.panel_roles.title'))

@section('content')
<x-admin.page-header :title="__('messages.panel_roles.title')" icon="bi-shield-check">
    <button type="button" class="btn btn-primary btn-icon" data-bs-toggle="modal" data-bs-target="#createRoleModal">
        <i class="bi bi-plus-circle"></i>
        {{ __('messages.panel_roles.add_role') }}
    </button>
</x-admin.page-header>

<div class="card shadow-sm">
    <div class="card-header">
        <h2 class="h5 mb-0">{{ __('messages.panel_roles.list') }}</h2>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>{{ __('messages.panel_roles.name') }}</th>
                        <th>{{ __('messages.panel_roles.description') }}</th>
                        <th>{{ __('messages.panel_roles.users_count') }}</th>
                        <th>{{ __('messages.panel_roles.permissions') }}</th>
                        <th class="text-end">{{ __('messages.common.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($roles as $role)
                        <tr>
                            <td>
                                <span class="badge me-1" style="background-color: {{ $role->color }};">&nbsp;</span>
                                <strong>{{ $role->name }}</strong>
                                @if($role->is_system)
                                    <span class="badge text-bg-secondary ms-1">{{ __('messages.panel_roles.system_badge') }}</span>
                                @endif
                            </td>
                            <td class="text-secondary small">{{ $role->description ?: '—' }}</td>
                            <td><span class="badge text-bg-light text-dark">{{ $role->users_count }}</span></td>
                            <td class="small">
                                @if($role->isAdminRole())
                                    <span class="badge text-bg-danger">{{ __('messages.panel_roles.all_permissions') }}</span>
                                @else
                                    {{ count($role->permissions ?? []) }}
                                @endif
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-primary btn-icon"
                                        data-bs-toggle="modal" data-bs-target="#editRoleModal{{ $role->id }}">
                                    <i class="bi bi-pencil"></i>
                                    {{ __('messages.common.edit') }}
                                </button>
                                @if(!$role->is_system)
                                    <form action="{{ route('admin.panel-roles.destroy', $role->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger btn-icon"
                                                data-confirm="{{ __('messages.panel_roles.confirm_delete') }}">
                                            <i class="bi bi-trash"></i>
                                            {{ __('messages.common.delete') }}
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Edit Role Modals --}}
@foreach($roles as $role)
    <div class="modal fade" id="editRoleModal{{ $role->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <form action="{{ route('admin.panel-roles.update', $role->id) }}" method="POST" class="modal-content">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h3 class="modal-title h5">{{ __('messages.panel_roles.edit_role') }}: {{ $role->name }}</h3>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('messages.common.close') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-5">
                            <label class="form-label">{{ __('messages.panel_roles.name') }}</label>
                            <input type="text" name="name" class="form-control" value="{{ $role->name }}" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label">{{ __('messages.panel_roles.description') }}</label>
                            <input type="text" name="description" class="form-control" value="{{ $role->description }}">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">{{ __('messages.panel_roles.color') }}</label>
                            <input type="color" name="color" class="form-control form-control-color w-100" value="{{ $role->color }}">
                        </div>
                    </div>

                    @if($role->is_system)
                        <div class="alert alert-info small mb-0">
                            <i class="bi bi-info-circle me-1"></i>
                            {{ __('messages.panel_roles.system_all_permissions_note') }}
                        </div>
                    @else
                        <label class="form-label fw-semibold">{{ __('messages.panel_roles.permissions') }}</label>
                        <div class="row g-3">
                            @foreach($groupedPermissions as $group => $perms)
                                <div class="col-md-6">
                                    <div class="border rounded p-3 h-100">
                                        <div class="fw-semibold small text-uppercase text-secondary mb-2">
                                            {{ __('messages.panel_roles.groups.' . $group) }}
                                        </div>
                                        @foreach($perms as $perm)
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox"
                                                       name="permissions[]"
                                                       value="{{ $perm }}"
                                                       id="edit_{{ $role->id }}_{{ str_replace('.', '_', $perm) }}"
                                                       {{ in_array($perm, $role->permissions ?? [], true) ? 'checked' : '' }}>
                                                <label class="form-check-label small" for="edit_{{ $role->id }}_{{ str_replace('.', '_', $perm) }}">
                                                    {{ __('messages.panel_roles.perms.' . $perm) }}
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('messages.common.cancel') }}</button>
                    <button type="submit" class="btn btn-primary btn-icon">
                        <i class="bi bi-save"></i>
                        {{ __('messages.common.save') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
@endforeach

{{-- Create Role Modal --}}
<div class="modal fade" id="createRoleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form action="{{ route('admin.panel-roles.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h3 class="modal-title h5">{{ __('messages.panel_roles.add_role') }}</h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('messages.common.close') }}"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-5">
                        <label class="form-label">{{ __('messages.panel_roles.name') }}</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label">{{ __('messages.panel_roles.description') }}</label>
                        <input type="text" name="description" class="form-control">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">{{ __('messages.panel_roles.color') }}</label>
                        <input type="color" name="color" class="form-control form-control-color w-100" value="#0d6efd">
                    </div>
                </div>

                <label class="form-label fw-semibold">{{ __('messages.panel_roles.permissions') }}</label>
                <div class="row g-3">
                    @foreach($groupedPermissions as $group => $perms)
                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100">
                                <div class="fw-semibold small text-uppercase text-secondary mb-2">
                                    {{ __('messages.panel_roles.groups.' . $group) }}
                                </div>
                                @foreach($perms as $perm)
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox"
                                               name="permissions[]"
                                               value="{{ $perm }}"
                                               id="create_{{ str_replace('.', '_', $perm) }}">
                                        <label class="form-check-label small" for="create_{{ str_replace('.', '_', $perm) }}">
                                            {{ __('messages.panel_roles.perms.' . $perm) }}
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('messages.common.cancel') }}</button>
                <button type="submit" class="btn btn-primary btn-icon">
                    <i class="bi bi-plus-circle"></i>
                    {{ __('messages.common.add') }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

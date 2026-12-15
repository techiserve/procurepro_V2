@extends('html.default')

@section('content')
<div class="body-content__header">
    <ul><li><a href="{{ route('master.gls.index') }}">Gls</a></li></ul>
</div>

<div class="body-content__wrapper">
    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card mb-4">
        <div class="card-header"><strong>{{ $editing ? 'Edit GL Account' : 'Add GL Account' }}</strong></div>
        <form method="POST" action="{{ $editing ? route('master.gls.update', $editing->id) : route('master.gls.store') }}">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label" for="gl-account">Account</label>
                        <input class="form-control" id="gl-account" name="account" type="text" maxlength="255"
                               value="{{ old('account', $editing?->account) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="gl-description">Description</label>
                        <input class="form-control" id="gl-description" name="accountDescription" type="text" maxlength="255"
                               value="{{ old('accountDescription', $editing?->accountDescription) }}" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="gl-type">Account Type</label>
                        <input class="form-control" id="gl-type" name="accountType" type="text" maxlength="255"
                               list="gl-account-types" value="{{ old('accountType', $editing?->accountType) }}">
                        <datalist id="gl-account-types">
                            @foreach ($accountTypes as $type)
                                <option value="{{ $type }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex justify-content-end gap-2">
                @if ($editing)
                    <a class="btn btn-outline-secondary" href="{{ route('master.gls.index') }}">Cancel</a>
                @endif
                <button class="btn btn-success" type="submit">{{ $editing ? 'Update' : 'Save' }}</button>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <strong>GL Accounts</strong>
            <form method="GET" action="{{ route('master.gls.index') }}" class="d-flex gap-2">
                <label class="visually-hidden" for="gl-search">Search GL accounts</label>
                <input class="form-control" id="gl-search" name="q" type="search" value="{{ $search }}"
                       placeholder="Search accounts">
                <button class="btn btn-primary" type="submit"><i class="fa fa-search" aria-hidden="true"></i> Search</button>
                @if ($search !== '')
                    <a class="btn btn-outline-secondary" href="{{ route('master.gls.index') }}">Clear</a>
                @endif
            </form>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-bordered align-middle">
                    <thead>
                        <tr>
                            <th scope="col">Account</th>
                            <th scope="col">Description</th>
                            <th scope="col">Account Type</th>
                            <th scope="col" class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($gls as $gl)
                            <tr>
                                <td>{{ $gl->account }}</td>
                                <td>{{ $gl->accountDescription }}</td>
                                <td>{{ $gl->accountType ?: '-' }}</td>
                                <td class="text-end" style="white-space: nowrap;">
                                    <a class="btn btn-info btn-sm" href="{{ route('master.gls.index', ['edit' => $gl->id]) }}">
                                        <i class="fa fa-pencil" aria-hidden="true"></i> Edit
                                    </a>
                                    <form method="POST" action="{{ route('master.gls.destroy', $gl->id) }}" class="d-inline"
                                          onsubmit="return confirm('Delete this GL account?');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-danger btn-sm" type="submit">
                                            <i class="fa fa-trash" aria-hidden="true"></i> Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">No GL accounts found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($gls->hasPages())
                <div class="mt-3">{{ $gls->links('pagination::bootstrap-5') }}</div>
            @endif
        </div>
    </div>
</div>
@endsection

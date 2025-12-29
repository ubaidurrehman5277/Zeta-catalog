@extends('admin.settings.layout')

@section('title', 'Edit FTP Source')

@section('breadcrumb')
    <i class="fa-solid fa-home text-gray-400"></i>
    <a href="{{ route('admin.dashboard') }}" class="text-gray-600 hover:text-emerald-600">Dashboard</a>
    <span class="text-gray-300">/</span>
    <a href="{{ route('admin.ftp-sources.index') }}" class="text-gray-600 hover:text-emerald-600">FTP Sources</a>
    <span class="text-gray-300">/</span>
    <span class="text-gray-600">Edit</span>
@endsection

@section('settings-content')
    @php $currentUser = auth()->user(); @endphp

    @include('components.toast-notifications')

    @if (!$currentUser->canUpdate('ftp-sources'))
        <div class="p-6">
            <div class="bg-red-50 border border-red-200 rounded-lg p-4 flex items-center gap-3">
                <i class="fas fa-exclamation-circle text-red-500 text-xl"></i>
                <div>
                    <h3 class="text-red-800 font-semibold">Access Denied</h3>
                    <p class="text-red-600 text-sm">You don't have permission to edit FTP sources.</p>
                </div>
            </div>
            <div class="mt-4">
                <a href="{{ route('admin.ftp-sources.index') }}"
                   class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-all">
                    <i class="fas fa-arrow-left"></i>
                    <span>Back to FTP Sources</span>
                </a>
            </div>
        </div>
    @else
        <div class="p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-6">Edit FTP Source</h2>

            <form action="{{ route('admin.ftp-sources.update', $ftpSource) }}" method="POST" class="space-y-6">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2 uppercase">NAME <span class="text-red-500">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $ftpSource->name) }}" class="form-input w-full" required>
                        @error('name') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2 uppercase">REGION <span class="text-red-500">*</span></label>
                        <select name="region_id" class="form-input w-full" required>
                            <option value="">-- Select --</option>
                            @foreach($regions as $r)
                                <option value="{{ $r->id }}" {{ old('region_id', $ftpSource->region_id) == $r->id ? 'selected' : '' }}>{{ $r->name }}</option>
                            @endforeach
                        </select>
                        @error('region_id') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2 uppercase">PROTOCOL <span class="text-red-500">*</span></label>
                        <select name="protocol" class="form-input w-full" required>
                            <option value="ftp" {{ old('protocol', $ftpSource->protocol) == 'ftp' ? 'selected' : '' }}>FTP</option>
                            <option value="sftp" {{ old('protocol', $ftpSource->protocol) == 'sftp' ? 'selected' : '' }}>SFTP</option>
                            <option value="ftps" {{ old('protocol', $ftpSource->protocol) == 'ftps' ? 'selected' : '' }}>FTPS</option>
                        </select>
                        @error('protocol') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2 uppercase">HOST <span class="text-red-500">*</span></label>
                        <input type="text" name="host" value="{{ old('host', $ftpSource->host) }}" class="form-input w-full" required>
                        @error('host') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2 uppercase">PORT <span class="text-red-500">*</span></label>
                        <input type="number" name="port" value="{{ old('port', $ftpSource->port) }}" min="1" max="65535" class="form-input w-full" required>
                        @error('port') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2 uppercase">USERNAME <span class="text-red-500">*</span></label>
                        <input type="text" name="username" value="{{ old('username', $ftpSource->username) }}" class="form-input w-full" required>
                        @error('username') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2 uppercase">PASSWORD</label>
                        <input type="password" name="password" class="form-input w-full" placeholder="Leave blank to keep current password">
                        <p class="text-sm text-gray-500 mt-1">Leave blank to keep current password.</p>
                        @error('password') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2 uppercase">PRODUCT FILE URL</label>
                        <input type="text" name="product_file_url" value="{{ old('product_file_url', $ftpSource->product_file_url) }}" class="form-input w-full" placeholder="/path/to/products.csv">
                        @error('product_file_url') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2 uppercase">PRICES FILE URL</label>
                        <input type="text" name="prices_file_url" value="{{ old('prices_file_url', $ftpSource->prices_file_url) }}" class="form-input w-full" placeholder="/path/to/prices.csv">
                        @error('prices_file_url') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex justify-end pt-4 border-t gap-2 border-gray-200">
                    <a href="{{ route('admin.ftp-sources.index') }}"
                       class="px-5 py-2.5 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition-all flex items-center gap-2">
                        <i class="far fa-times-circle"></i>
                        <span>Cancel</span>
                    </a>
                    <button type="submit" class="btn-primary flex items-center gap-2">
                        <i class="far fa-save"></i>
                        <span>Update FTP Source</span>
                    </button>
                </div>
            </form>
        </div>
    @endif
@endsection

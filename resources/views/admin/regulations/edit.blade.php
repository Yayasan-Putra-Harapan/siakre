@extends('layouts.admin')

@section('title', 'Edit Peraturan Penilaian - ' . $regulation->title)
@section('page_title', 'Edit Peraturan')

@section('content')
    <div class="max-w-3xl mx-auto">
        <x-admin.page-header
            title="Edit Peraturan Penilaian"
            :subtitle="$regulation->input_mode === 'upload' ? 'Perbarui data pedoman, ambang batas nilai prediksi, atau ganti file dokumen peraturan.' : 'Perbarui informasi dasar dan ambang batas nilai prediksi peraturan.'"
            :backUrl="route('admin.regulations.index')"
            backLabel="Kembali ke Daftar Peraturan" />

        <div class="modern-card rounded-xl p-5 sm:p-6 shadow-2xs">
            <form method="POST" action="{{ route('admin.regulations.update', $regulation) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                @include('admin.regulations._form')
            </form>
        </div>
    </div>
@endsection

@extends('layouts.admin')

@section('title', 'Buat Akun Operator Baru')
@section('page_title', 'Tambah Operator')

@section('content')
    <div class="max-w-3xl mx-auto">
        <x-admin.page-header
            title="Buat Akun Operator Baru"
            subtitle="Daftarkan akun operator untuk mengelola arsip dan prediksi akreditasi satuan pendidikan."
            :backUrl="route('admin.operators.index')"
            backLabel="Kembali ke Daftar Operator" />

        <div class="modern-card p-6 sm:p-8">
            <form method="POST" action="{{ route('admin.operators.store') }}">
                @csrf
                @include('admin.operators._form')
            </form>
        </div>
    </div>
@endsection

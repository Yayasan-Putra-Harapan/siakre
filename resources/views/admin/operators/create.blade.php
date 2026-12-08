@extends('layouts.admin')

@section('title', 'Buat Akun Operator Baru')
@section('page_title', 'Tambah Operator')

@section('content')
    <div class="w-full">
        <x-admin.page-header
            :title="($mdmEnabled ?? false) ? 'Tugaskan Operator dari Master Data' : 'Buat Akun Operator Baru'"
            :subtitle="($mdmEnabled ?? false)
                ? 'Pilih pegawai/guru aktif dari Master Data Yayasan Putra Harapan untuk diberi kewenangan Operator SISPENA pada salah satu dari 6 satuan pendidikan.'
                : 'Daftarkan akun operator untuk mengelola arsip dan prediksi akreditasi satuan pendidikan.'"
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

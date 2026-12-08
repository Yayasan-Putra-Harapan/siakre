@extends('layouts.admin')

@section('title', 'Edit Akun Operator - ' . $operator->name)
@section('page_title', 'Edit Operator')

@section('content')
    <div class="w-full">
        <x-admin.page-header
            :title="($operator->isMasterManaged() || ($mdmEnabled ?? false)) ? 'Atur Penugasan Unit Operator' : 'Edit Akun Operator'"
            :subtitle="($operator->isMasterManaged() || ($mdmEnabled ?? false))
                ? 'Perbarui unit sekolah tujuan, NPSN, atau ID akun SISPENA. Nama, email, dan kata sandi dikelola terpusat oleh Master Data Yayasan.'
                : 'Perbarui data login, profil sekolah, atau reset kata sandi operator.'"
            :backUrl="route('admin.operators.index')"
            backLabel="Kembali ke Daftar Operator" />

        <div class="modern-card p-6 sm:p-8">
            <form method="POST" action="{{ route('admin.operators.update', $operator) }}">
                @csrf
                @method('PUT')
                @include('admin.operators._form')
            </form>
        </div>
    </div>
@endsection

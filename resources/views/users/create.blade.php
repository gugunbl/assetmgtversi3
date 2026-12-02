@extends('layouts.app')

@push('pg_btn')
    <a href="{{ route('users.index') }}" class="btn btn-sm btn-outline-white shadow-sm font-weight-bold" style="border-radius: 8px;">
        <i class="fas fa-arrow-left mr-1"></i> Kembali ke Daftar User
    </a>
@endpush

@section('content')
<style>
    .create-user-shell {
        max-width: 1080px;
        margin: 0 auto;
    }
    .modern-form-card {
        border: 0;
        border-radius: 16px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        background: #ffffff;
        overflow: hidden;
    }
    .form-section-banner {
        display: flex;
        align-items: center;
        gap: 12px;
        padding-bottom: 12px;
        margin-bottom: 24px;
        border-bottom: 1px solid #edf2f7;
    }
    .form-section-banner .icon-badge {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        display: grid;
        place-items: center;
        background: rgba(218, 37, 29, 0.1);
        color: #da251d;
        font-size: 0.95rem;
    }
    .form-section-banner h5 {
        margin: 0;
        font-weight: 700;
        color: #1a202c;
        font-size: 1.05rem;
    }
    .form-section-banner p {
        margin: 0;
        font-size: 0.8rem;
        color: #718096;
    }
    .form-control-custom {
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        padding: 0.65rem 0.9rem;
        font-size: 0.9rem;
        transition: all 0.2s;
    }
    .form-control-custom:focus {
        border-color: #da251d;
        box-shadow: 0 0 0 3px rgba(218, 37, 29, 0.12);
    }
    .project-card-container {
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        background: #f8fafc;
        padding: 16px;
    }
    .avatar-preview-box {
        width: 72px;
        height: 72px;
        border-radius: 50%;
        background: #f1f5f9;
        display: grid;
        place-items: center;
        border: 2px dashed #cbd5e1;
        overflow: hidden;
    }
    .badge-company-chip {
        font-size: 0.75rem;
        padding: 3px 8px;
        border-radius: 6px;
        background: #e2e8f0;
        color: #475569;
        font-weight: 600;
    }
</style>

<div class="create-user-shell py-4">
    <div class="modern-form-card card mb-5">
        <div class="card-body p-4 p-md-5">
            {!! Form::open(['route' => 'users.store', 'files' => true, 'id' => 'user-create-form']) !!}
                
                {{-- SECTION 1: PROFIL & IDENTITAS --}}
                <div class="form-section-banner">
                    <div class="icon-badge">
                        <i class="fas fa-user"></i>
                    </div>
                    <div>
                        <h5>Informasi Profil Pengguna</h5>
                        <p>Lengkapi nama, email aktif, dan nomor kontak user</p>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="form-group">
                            <label class="form-control-label font-weight-bold" for="name">Nama Lengkap <span class="text-danger">*</span></label>
                            {{ Form::text('name', null, ['class' => 'form-control form-control-custom', 'placeholder' => 'Masukkan nama lengkap...', 'required']) }}
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="form-group">
                            <label class="form-control-label font-weight-bold" for="email">Alamat Email <span class="text-danger">*</span></label>
                            {{ Form::email('email', null, ['class' => 'form-control form-control-custom', 'placeholder' => 'user@perusahaan.com', 'required']) }}
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="form-group">
                            <label class="form-control-label font-weight-bold" for="phone_number">Nomor Telepon / WhatsApp</label>
                            {{ Form::text('phone_number', null, ['class' => 'form-control form-control-custom', 'placeholder' => '08xxxxxxxxxx']) }}
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="form-group">
                            <label class="form-control-label font-weight-bold">Foto Profil</label>
                            <div class="d-flex align-items-center gap-3">
                                <div id="holder" class="avatar-preview-box mr-3">
                                    <i class="fas fa-camera text-muted fa-lg"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <a id="uploadFile" data-input="thumbnail" data-preview="holder" class="btn btn-sm btn-outline-secondary font-weight-bold" style="border-radius: 8px;">
                                        <i class="fa fa-picture-o mr-1"></i> Pilih Foto
                                    </a>
                                    <input id="thumbnail" class="form-control d-none" type="text" name="profile_photo">
                                    <div class="text-muted small mt-1">Format JPG, PNG (Maks 2MB)</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- SECTION 2: ACCESS & MULTI-COMPANY TENANT --}}
                <div class="form-section-banner mt-4">
                    <div class="icon-badge">
                        <i class="fas fa-building"></i>
                    </div>
                    <div>
                        <h5>Akses Role & Penetapan Company</h5>
                        <p>Pilih hak akses peran dan satu atau beberapa company tempat akun ini bertugas</p>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="form-group">
                            <label class="form-control-label font-weight-bold" for="role">Hak Akses / Role <span class="text-danger">*</span></label>
                            {{ Form::select('role', $roles, null, [
                                'class'=> 'selectpicker form-control',
                                'data-style' => 'btn-white border text-dark',
                                'data-live-search' => 'true',
                                'title' => 'Pilih Role Pengguna...',
                                'required'
                            ]) }}
                        </div>
                    </div>

                    <div class="col-md-6 mb-3">
                        <div class="form-group">
                            <label class="form-control-label font-weight-bold" for="company_select">
                                Company / Tenant <span class="text-danger">*</span>
                            </label>
                            {{ Form::select('company_id[]', $companies, isset($currentCompany) ? [$currentCompany->id] : null, [
                                'class'=> 'selectpicker form-control',
                                'id' => 'company_select',
                                'data-style' => 'btn-white border text-dark font-weight-bold',
                                'multiple' => 'multiple',
                                'data-live-search' => 'true',
                                'data-actions-box' => 'true',
                                'title' => 'Pilih Company...',
                                'required'
                            ]) }}
                            <small class="form-text text-muted">
                                <i class="fas fa-info-circle text-primary mr-1"></i> Pilihan company akan otomatis memuat daftar project terkait di bawah.
                            </small>
                        </div>
                    </div>
                </div>

                {{-- SECTION 3: PROJECT & TEAM ASSIGNMENT --}}
                <div class="form-section-banner mt-4">
                    <div class="icon-badge">
                        <i class="fas fa-project-diagram"></i>
                    </div>
                    <div>
                        <h5>Penugasan Project & Support</h5>
                        <p>Tentukan project spesifik yang di-handle atau gunakan mode All Projects</p>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="project-card-container">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <label class="form-control-label font-weight-bold m-0" for="project_select">Project yang Dikelola</label>
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input" id="all_projects_check">
                                    <label class="custom-control-label text-dark font-weight-bold small" for="all_projects_check">Semua Project</label>
                                </div>
                            </div>
                            
                            {{ Form::select('id_project[]', $projects, null, [ 
                                'class'=> 'selectpicker form-control', 
                                'id' => 'project_select', 
                                'data-style' => 'btn-white border text-dark',
                                'multiple' => 'multiple',
                                'data-live-search' => 'true',
                                'data-actions-box' => 'true',
                                'data-selected-text-format' => 'count > 2',
                                'title' => 'Pilih Project...'
                            ]) }}
                            <div id="project-loading" class="text-primary small mt-2 d-none">
                                <i class="fas fa-spinner fa-spin mr-1"></i> Memuat project sesuai company terpilih...
                            </div>
                            <small class="text-muted d-block mt-2">Daftar project tersaring berdasarkan pilihan company aktif di atas.</small>
                        </div>
                    </div>

                    <div class="col-md-6 mb-3">
                        <div class="project-card-container">
                            <label class="form-control-label font-weight-bold mb-2">Team Support Terhubung</label>
                            <div id="team_support_container" class="bg-white border rounded p-3" style="max-height: 180px; overflow-y: auto;">
                                <div id="team_support_list">
                                    <div class="text-muted small">Pilih project untuk melihat penugasan team support.</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- SECTION 4: KEAMANAN / PASSWORD --}}
                <div class="form-section-banner mt-4">
                    <div class="icon-badge">
                        <i class="fas fa-lock"></i>
                    </div>
                    <div>
                        <h5>Kredensial Password</h5>
                        <p>Atur password awal untuk akun baru ini (minimal 6 karakter)</p>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="form-group">
                            <label class="form-control-label font-weight-bold" for="password">Password Baru <span class="text-danger">*</span></label>
                            {{ Form::password('password', ['class' => 'form-control form-control-custom', 'placeholder' => '••••••••', 'required']) }}
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="form-group">
                            <label class="form-control-label font-weight-bold" for="password_confirmation">Konfirmasi Password <span class="text-danger">*</span></label>
                            {{ Form::password('password_confirmation', ['class' => 'form-control form-control-custom', 'placeholder' => '••••••••', 'required']) }}
                        </div>
                    </div>
                </div>

                <div class="d-flex align-items-center justify-content-between pt-4 mt-3 border-top">
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" name="status" value="1" class="custom-control-input" id="user_status" checked>
                        <label class="custom-control-label text-dark font-weight-bold" for="user_status">Aktifkan Akun Ini Langsung</label>
                    </div>
                    <div>
                        <a href="{{ route('users.index') }}" class="btn btn-secondary px-4 mr-2" style="border-radius: 8px;">Batal</a>
                        <button type="submit" class="btn btn-primary px-4 shadow font-weight-bold" style="border-radius: 8px;">
                            <i class="fas fa-save mr-1"></i> Simpan User Baru
                        </button>
                    </div>
                </div>

            {!! Form::close() !!}
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('vendor/laravel-filemanager/js/stand-alone-button.js') }}"></script>
    <script>
        jQuery(document).ready(function(){
            jQuery('#uploadFile').filemanager('file');
            
            // Inisialisasi selectpicker Bootstrap
            $('.selectpicker').selectpicker();

            // Interaksi Mode All Projects
            $('#all_projects_check').on('change', function() {
                if($(this).is(':checked')) {
                    $('#project_select').selectpicker('deselectAll');
                    $('#project_select').prop('disabled', true);
                } else {
                    $('#project_select').prop('disabled', false);
                }
                $('#project_select').selectpicker('refresh');
                updateTeamSupportList();
            });

            $('#project_select').on('change', function() {
                updateTeamSupportList();
            });

            // REAKTIF: Ketika Company Dipilih / Diubah -> Muat Project Sesuai Company
            $('#company_select').on('change', function() {
                loadProjectsByCompanies();
            });

            function loadProjectsByCompanies() {
                let companyIds = $('#company_select').val();
                $('#project-loading').removeClass('d-none');

                $.ajax({
                    url: "{{ route('projects.by-companies') }}",
                    method: "GET",
                    data: {
                        company_ids: companyIds || []
                    },
                    success: function(projects) {
                        $('#project-loading').addClass('d-none');
                        
                        let currentSelected = $('#project_select').val() || [];
                        $('#project_select').empty();

                        if (projects.length > 0) {
                            projects.forEach(function(item) {
                                let isSelected = currentSelected.includes(String(item.id_project)) ? 'selected' : '';
                                $('#project_select').append(`<option value="${item.id_project}" ${isSelected}>${item.nama_project}</option>`);
                            });
                        }

                        $('#project_select').selectpicker('refresh');
                        updateTeamSupportList();
                    },
                    error: function() {
                        $('#project-loading').addClass('d-none');
                    }
                });
            }

            function updateTeamSupportList() {
                let projectIds = $('#project_select').val();
                let isAllProjects = $('#all_projects_check').is(':checked');
                
                $.ajax({
                    url: "{{ route('projects.get-team-supports') }}",
                    method: "GET",
                    data: {
                        project_ids: isAllProjects ? [] : projectIds
                    },
                    success: function(response) {
                        let listHtml = '';
                        if (response.length > 0) {
                            response.forEach(function(team) {
                                listHtml += `
                                    <div class="custom-control custom-checkbox mb-2">
                                        <input type="checkbox" name="team_support[]" value="${team.id}" class="custom-control-input" id="team_${team.id}">
                                        <label class="custom-control-label" for="team_${team.id}">${team.name}</label>
                                    </div>
                                `;
                            });
                        } else {
                            listHtml = '<div class="text-muted small">Tidak ada team support yang terhubung dengan project ini.</div>';
                        }
                        $('#team_support_list').html(listHtml);
                    }
                });
            }

            // Panggilan inisial saat halaman dimuat
            if ($('#company_select').val() && $('#company_select').val().length > 0) {
                loadProjectsByCompanies();
            } else if ($('#all_projects_check').is(':checked')) {
                updateTeamSupportList();
            }
        });
    </script>
@endpush

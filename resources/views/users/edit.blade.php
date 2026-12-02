@extends('layouts.app')
@push('pg_btn')
    <a href="{{route('users.index')}}" class="btn btn-sm btn-neutral">All Users</a>
@endpush
@section('content')
    <div class="row">
        <div class="col-md-12">
            <div class="card mb-5">
                <div class="card-body">
                    @can('update-user')
                    {!! Form::open(['route' => ['users.update', $user], 'method'=>'put', 'files' => true]) !!}
                    @endcan
                    <h6 class="heading-small text-muted mb-4">User information</h6>
                        <div class="pl-lg-4">
                            <div class="row">
                                <div class="col-lg-6">
                                    <div class="form-group">
                                        {{ Form::label('name', 'Name', ['class' => 'form-control-label']) }}
                                        {{ Form::text('name', $user->name, ['class' => 'form-control']) }}
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="form-group">
                                        {{ Form::label('email', 'E-mail', ['class' => 'form-control-label']) }}
                                        {{ Form::email('email', $user->email, ['class' => 'form-control']) }}
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        {{ Form::label('phone_number', 'Phone number', ['class' => 'form-control-label']) }}
                                        {{ Form::text('phone_number', $user->phone_number, ['class' => 'form-control']) }}
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        {{ Form::label('profile_photo', 'Photo', ['class' => 'form-control-label d-block']) }}
                                        <div class="input-group">
                                            <span class="input-group-btn">
                                              <a id="uploadFile" data-input="thumbnail" data-preview="holder" class="btn btn-secondary">
                                                <i class="fa fa-picture-o"></i> Choose Photo
                                              </a>
                                            </span>
                                            <input id="thumbnail" class="form-control d-none" type="text" name="profile_photo">
                                        </div>
                                </div>
                            </div>

                                        <div class="col-md-2">
                                            @if ($user->profile_photo)
                                                <a href="{{ asset($user->profile_photo) }}" target="_blank">
                                                    <img alt="Image placeholder"
                                                    class="avatar avatar-xl  rounded-circle"
                                                    data-toggle="tooltip" data-original-title="{{ $user->name }} Logo"
                                                    src="{{ asset($user->profile_photo) }}">
                                                </a>
                                            @endif
                                    </div>
                                <div class="col-lg-6">
                                    <div class="form-group">
                                        {{ Form::label('role', 'Select Role', ['class' => 'form-control-label']) }}
                                        {{ Form::select('role', $roles, $user->roles, [ 'class'=> 'selectpicker form-control', 'data-live-search' => 'true', 'placeholder' => 'Select role...']) }}
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="form-group">
                                        {{ Form::label('company_id', 'Company / Tenant (Pilih satu atau lebih)', ['class' => 'form-control-label']) }}
                                        {{ Form::select('company_id[]', $companies, $userCompanyIds, [
                                            'class'=> 'selectpicker form-control',
                                            'id' => 'company_select',
                                            'multiple' => 'multiple',
                                            'data-live-search' => 'true',
                                            'data-actions-box' => 'true',
                                            'title' => 'Pilih Company...'
                                        ]) }}
                                        <small class="form-text text-muted">User hanya dapat mengakses data company yang dipilih.</small>
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="form-group" id="project_select_container">
                                        {{ Form::label('id_project', 'Handle Project (Select 1 or more, Leave empty for All)', ['class' => 'form-control-label']) }}
                                        @php
                                            $userProjects = $user->projects->pluck('id_project')->toArray();
                                            $isAllProjects = count($userProjects) === 0;
                                        @endphp
                                        <div class="custom-control custom-checkbox mb-2">
                                            <input type="checkbox" class="custom-control-input" id="all_projects_check" {{ $isAllProjects ? 'checked' : '' }}>
                                            <label class="custom-control-label" for="all_projects_check">All Projects (Admin Mode)</label>
                                        </div>
                                        {{ Form::select('id_project[]', $projects, $userProjects, [ 
                                            'class'=> 'selectpicker form-control', 
                                            'id' => 'project_select', 
                                            'multiple' => 'multiple', 
                                            'data-live-search' => 'true',
                                            'data-actions-box' => 'true',
                                            'data-selected-text-format' => 'count > 3',
                                            'title' => 'Pilih Project...',
                                            'disabled' => $isAllProjects
                                        ]) }}
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="form-group">
                                        {{ Form::label('team_support', 'Team Support', ['class' => 'form-control-label']) }}
                                        <div id="team_support_container" class="border rounded p-3" style="max-height: 200px; overflow-y: auto;">
                                            <div id="team_support_list">
                                                <!-- Dynamic Content -->
                                                <div class="text-center py-2"><i class="fa fa-spinner fa-spin"></i> Loading...</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <hr class="my-4" />
                        <!-- Address -->
                        <h6 class="heading-small text-muted mb-4">Password information</h6>
                        <div class="pl-lg-4">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        {{ Form::label('password', 'Password', ['class' => 'form-control-label']) }}
                                        {{ Form::password('password', ['class' => 'form-control']) }}
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        {{ Form::label('password_confirmation', 'Confirm password', ['class' => 'form-control-label']) }}
                                        {{ Form::password('password_confirmation', ['class' => 'form-control']) }}
                                    </div>
                                </div>
                            </div>
                        </div>
                        <hr class="my-4" />
                        <div class="pl-lg-4">
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="custom-control custom-checkbox">
                                        {!! Form::hidden('status', 0) !!}
                                        <input type="checkbox" name="status" value="1" {{ $user->status ? 'checked' : ''}} class="custom-control-input" id="status">
                                        {{ Form::label('status', 'Status', ['class' => 'custom-control-label']) }}
                                    </div>
                                </div>
                                @can('update-user')
                                <div class="col-md-12">
                                    {{ Form::submit('Submit', ['class'=> 'mt-5 btn btn-primary']) }}
                                </div>
                                @endcan
                            </div>
                        </div>
                    @can('update-user')
                    {!! Form::close() !!}
                    @endcan
                </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
<style>
/* === SELECT2 ARGON THEME FIX === */
.select2-container--bootstrap4 .select2-selection {
    min-height: 44px;
    border: 1px solid #cad1d7;
    border-radius: .375rem;
    padding: .375rem .75rem;
    background-color: #fff;
}

.select2-container--bootstrap4 .select2-selection--single {
    display: flex;
    align-items: center;
}

.select2-container--bootstrap4 .select2-selection__rendered {
    padding-left: 0;
    line-height: normal;
    color: #8898aa;
}

.select2-container--bootstrap4 .select2-selection__arrow {
    height: 100%;
    top: 0;
    right: 8px;
}

.select2-container--bootstrap4.select2-container--focus .select2-selection,
.select2-container--bootstrap4.select2-container--open .select2-selection {
    border-color: #5e72e4;
    box-shadow: 0 0 0 0.2rem rgba(94,114,228,.25);
}

.select2-search--dropdown .select2-search__field {
    height: 40px;
    padding: .375rem .75rem;
    border-radius: .375rem;
}
</style>
@endpush

@push('scripts')
    <script src="{{ asset('vendor/laravel-filemanager/js/stand-alone-button.js') }}"></script>
    <script>
        jQuery(document).ready(function(){
            jQuery('#uploadFile').filemanager('file');
            
            // Initialize selectpicker
            $('.selectpicker').selectpicker();

            // Selected team supports for this user
            let selectedTeamSupports = {!! json_encode($user->teamSupports->pluck('id')->toArray()) !!};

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
                                let checked = selectedTeamSupports.includes(team.id) ? 'checked' : '';
                                listHtml += `
                                    <div class="custom-control custom-checkbox mb-2">
                                        <input type="checkbox" name="team_support[]" value="${team.id}" ${checked} class="custom-control-input" id="team_${team.id}">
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

            // Initial call
            updateTeamSupportList();

            // Track changes to selected team supports if user checks/unchecks
            $(document).on('change', 'input[name="team_support[]"]', function() {
                let val = parseInt($(this).val());
                if($(this).is(':checked')) {
                    if(!selectedTeamSupports.includes(val)) selectedTeamSupports.push(val);
                } else {
                    selectedTeamSupports = selectedTeamSupports.filter(id => id !== val);
                }
            });
        })
    </script>
@endpush

<!-- Top navbar -->
<nav class="navbar navbar-top navbar-expand-md navbar-dark" id="navbar-main">
    <div class="container-fluid">
        <!-- Brand -->
        <a class="h4 mb-0 text-white text-uppercase d-none d-lg-inline-block"
            href="{{ route('home') }}"
        >
            Plataforma UMP
        </a>
        <!-- Form -->
        <!-- User -->
        <ul class="navbar-nav align-items-center ml-auto d-none d-md-flex">
            <li class="nav-item dropdown">
                <a class="nav-link pr-0"
                    href="#" role="button"
                    data-toggle="dropdown"
                    aria-haspopup="true"
                    aria-expanded="false"
                >
                    <div class="media align-items-center">
                        <span class="mb-0 text-white" aria-hidden="true">
                            <i class="fas fa-user-circle fa-lg"></i>
                        </span>
                        <div class="media-body ml-2 d-none d-lg-block">
                            <span class="mb-0 text-sm font-weight-bold">
                                {{ auth()->user()->name }}
                            </span>
                        </div>
                    </div>
                </a>
                <div class="dropdown-menu dropdown-menu-arrow dropdown-menu-right">
                    <a href="#"  data-toggle="modal" data-target="#trocar-senha" class="dropdown-item">
                        <i class="ni ni-settings-gear-65"></i>
                        <span>Trocar Senha</span>
                    </a>
                    
                    @if(auth()->user()->instancia())
                    <a href="#" class="dropdown-item" 
                       onclick="copiarIdInstancia()"
                       data-instancia-id="{{ auth()->user()->instancia()->id }}">
                        <i class="ni ni-key-25"></i>
                        <span>Copiar Meu Token</span>
                    </a>
                    @endif
                    
                    <div class="dropdown-divider"></div>
                    <a href="#" class="dropdown-item" onclick="event.preventDefault();
                    document.getElementById('logout-form').submit();">
                        <i class="ni ni-user-run"></i>
                        <span>{{ __('Logout') }}</span>
                    </a>
                </div>
            </li>
        </ul>
    </div>
</nav>
<div class="modal fade" id="trocar-senha" tabindex="-1" aria-labelledby="trocar-senhaLabel" aria-hidden="true"
    @if(auth()->user()?->must_change_password || session('forcar_troca_senha')) data-backdrop="static" data-keyboard="false" @endif>
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="trocar-senhaLabel">Trocar Senha</h5>
                @unless(auth()->user()?->must_change_password || session('forcar_troca_senha'))
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                @endunless
            </div>
            {!! Form::open(['method' => 'POST', 'route' => 'dashboard.trocar-senha', 'class' => 'form-horizontal']) !!}
            <div class="modal-body">
                @if(auth()->user()?->must_change_password || session('forcar_troca_senha'))
                    <p class="text-danger">É necessário definir uma nova senha para continuar usando o sistema.</p>
                @endif
                <div class="form-group{{ $errors->has('antiga_senha') ? ' has-error' : '' }}">
                    {!! Form::label('antiga_senha', 'Senha Antiga', ['class' => 'control-label']) !!}
                    {!! Form::password(
                        'antiga_senha',
                        ['class' => 'form-control', 'required' => 'required', 'autocomplete' => 'off']
                    ) !!}
                    <small class="text-danger">{{ $errors->first('antiga_senha') }}</small>
                </div>
                <div class="form-group{{ $errors->has('nova_senha') ? ' has-error' : '' }}">
                {!! Form::label('nova_senha', 'Nova Senha', ['class' => 'control-label']) !!}
                {!! Form::password(
                    'nova_senha',
                    ['class' => 'form-control', 'required' => 'required', 'autocomplete' => 'off', 'minlength' => 8]
                ) !!}
                <small class="text-danger">{{ $errors->first('nova_senha') }}</small>

                </div>
            </div>
            <div class="modal-footer">
                @unless(auth()->user()?->must_change_password || session('forcar_troca_senha'))
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Fechar</button>
                @endunless
                <button type="submit" class="btn btn-primary">Salvar</button>
            </div>
            {!! Form::close() !!}
        </div>
    </div>
</div>
@if(auth()->user()?->must_change_password || session('forcar_troca_senha'))
<script>
    document.addEventListener('DOMContentLoaded', function () {
        $('#trocar-senha').modal('show');
    });
</script>
@endif

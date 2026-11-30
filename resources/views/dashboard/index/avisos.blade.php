@php
    $game = $game ?? DashboardHelper::getGamificacao();
@endphp
<div class="card avisos-card shadow h-100">
    <div class="card-header bg-transparent">
        <div class="row align-items-center">
            <div class="col">
                <h2 class="text-white mb-0">Avisos</h2>
            </div>
        </div>
    </div>
    <div class="card-body avisos-lista">
        @if($game)
            @foreach($game->avisosPontos as $avisoGame)
                <div class="aviso-item {{ $avisoGame['tipo'] === 'aviso' ? 'warn' : '' }}">
                    <div class="aviso-dot">
                        <i class="fas {{ $avisoGame['tipo'] === 'aviso' ? 'fa-info' : 'fa-exclamation' }}"></i>
                    </div>
                    <div>
                        <b style="display:block;font-size:12.5px;margin-bottom:2px">{{ $avisoGame['titulo'] }}</b>
                        <span style="font-size:11.5px;color:#B7C1E0;line-height:1.4">{{ $avisoGame['texto'] }}</span>
                        <span style="font-size:10.5px;color:#FFD8A8;font-weight:700;margin-top:4px;display:block">
                            {{ $avisoGame['pts'] }} pts em risco
                        </span>
                    </div>
                </div>
            @endforeach
        @endif
        @if(!DashboardHelper::entregouRelatorio())
        <div class="aviso-item">
            <div class="aviso-dot"><i class="fas fa-exclamation"></i></div>
            <div>
                <b style="display:block;font-size:12.5px;margin-bottom:2px">Formulários Estatísticos</b>
                <span style="font-size:11.5px;color:#B7C1E0">Não deixe para a última hora</span>
            </div>
        </div>
        @endif
        @can('rota-permitida', ['dashboard.federacoes.index'])
        @if(!DashboardHelper::entregouComprovante())
        <div class="aviso-item">
            <div class="aviso-dot"><i class="fas fa-exclamation"></i></div>
            <div>
                <b style="display:block;font-size:12.5px;margin-bottom:2px">Anexe seu comprovante de ACI</b>
                <span style="font-size:11.5px;color:#B7C1E0">Necessário para pontuar no pilar Anuidade.</span>
            </div>
        </div>
        @endif
        @endCan
    </div>
</div>

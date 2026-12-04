<div class="dropdown">
    <button
        class="btn btn-primary btn-sm dropdown-toggle"
        type="button"
        data-toggle="dropdown"
        aria-expanded="false"
    >
        Ações
    </button>
    <div class="dropdown-menu" aria-labelledby="dropdownMenuButton">
        <a href="/{{$url}}" class="dropdown-item" target="_blank">Abrir Documento</a>
        @if($confirmar['permissao'])
        <button type="button" class="dropdown-item"
            onclick="alertConfirmar('{{ route('dashboard.comissao-executiva.confirmar', $id) }}', '{{ $confirmar['status'] ? 'Recusar recebimento deste documento?' : 'Confirmar recebimento deste documento?' }}', 'POST')">
            {{ $confirmar['status'] ? 'Recusar Recebimento' : 'Confirmar Recebimento' }}
        </button>
        @endif
        @if($delete)
        <button class="dropdown-item" onclick="deleteRegistro('{{ route('dashboard.ce-sinodal.remover-documento', $id) }}')">Apagar</button>
        @endif
    </div>
</div>

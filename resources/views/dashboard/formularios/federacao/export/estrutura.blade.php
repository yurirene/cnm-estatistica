<table  width="100%">
    <tr>
        <td>UMPs Organizadas</td>
        <td align="right"><span class="badge bg-primary ">{{ $formulario->estrutura['ump_organizada'] ?? 0 }}</span></td>
    </tr>
    <tr>
        <td>UMPs não Organizadas</td>
        <td align="right"><span class="badge bg-primary">{{ $formulario->estrutura['ump_nao_organizada'] ?? 0 }}</span></td>
    </tr>
    <tr>
        <td>UMPs que repassaram a ACI</td>
        <td align="right"><span class="badge bg-primary">{{ $formulario->estrutura['nro_repasse'] ?? 0 }}</span></td>
    </tr>
    <tr>
        <td>UMPs que não repassaram a ACI</td>
        <td align="right"><span class="badge bg-primary">{{ $formulario->estrutura['nro_sem_repasse'] ?? 0 }}</span></td>
    </tr>
    <tr>
        <td>Repasse da ACI</td>
        <td align="right"><span class="badge bg-primary">{{ data_get($formulario, 'aci.repasse') == 'S' ? data_get($formulario, 'aci.valor', 0) : 0 }}</span></td>
    </tr>
</table>
<table  width="100%">

    <tr>
        <td>Federações Organizadas</td>
        <td align="right"><span class="badge bg-primary ">{{ data_get($formulario, 'estrutura.federacao_organizada', 0) }}</span></td>
    </tr>
    <tr>
        <td>Federações não Organizadas</td>
        <td align="right"><span class="badge bg-primary">{{ data_get($formulario, 'estrutura.federacao_nao_organizada', 0) }}</span></td>
    </tr>
    <tr>
        <td>Federações que repassaram a ACI</td>
        <td align="right"><span class="badge bg-primary">{{ data_get($formulario, 'aci.federacao_repassaram', 0) }}</span></td>
    </tr>
    <tr>
        <td>Federações que não repassaram a ACI</td>
        <td align="right"><span class="badge bg-primary">{{ data_get($formulario, 'aci.federacao_nao_repassaram', 0) }}</span></td>
    </tr>

</table>

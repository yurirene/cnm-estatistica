<table  width="100%">
    <tr>
        <td>Solteiros</td>
        <td align="right"><span class="badge bg-primary ">{{ data_get($formulario, 'estado_civil.solteiros', 0) }}</span></td>
    </tr>
    <tr>
        <td>Casados</td>
        <td align="right"><span class="badge bg-primary">{{ data_get($formulario, 'estado_civil.casados', 0) }}</span></td>
    </tr>
    <tr>
        <td>Divorciados</td>
        <td align="right"><span class="badge bg-primary">{{ data_get($formulario, 'estado_civil.divorciados', 0) }}</span></td>
    </tr>
    <tr>
        <td>Viúvos</td>
        <td align="right"><span class="badge bg-primary">{{ data_get($formulario, 'estado_civil.viuvos', 0) }}</span></td>
    </tr>
    <tr>
        <td>Com filhos</td>
        <td align="right"><span class="badge bg-primary">{{ data_get($formulario, 'estado_civil.filhos', 0) }}</span></td>
    </tr>
</table>

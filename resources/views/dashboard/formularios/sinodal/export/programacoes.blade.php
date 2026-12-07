<table  width="100%">
    <tr>
        <td>Social</td>
        <td align="right"><span class="badge bg-primary ">{{ data_get($formulario, 'programacoes.social', 0) }}</span></td>
    </tr>
    <tr>
        <td>Evangelístico/Missional</td>
        <td align="right"><span class="badge bg-primary">{{ data_get($formulario, 'programacoes.evangelistico', data_get($formulario, 'programacoes.evangelistica', 0)) }}</span></td>
    </tr>
    <tr>
        <td>Espiritual</td>
        <td align="right"><span class="badge bg-primary">{{ data_get($formulario, 'programacoes.espiritual', 0) }}</span></td>
    </tr>
    <tr>
        <td>Recreativo</td>
        <td align="right"><span class="badge bg-primary">{{ data_get($formulario, 'programacoes.recreativo', 0) }}</span></td>
    </tr>
    <tr>
        <td>Oração e Vigílias</td>
        <td align="right"><span class="badge bg-primary">{{ data_get($formulario, 'programacoes.oracao', 0) }}</span></td>
    </tr>
</table>

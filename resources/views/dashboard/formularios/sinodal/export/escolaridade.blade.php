<table  width="100%">
    <tr>
        <td>Ensino Fundamental</td>
        <td align="right"><span class="badge bg-primary ">{{ data_get($formulario, 'escolaridade.fundamental', 0) }}</span></td>
    </tr>
    <tr>
        <td>Ensino Médio</td>
        <td align="right"><span class="badge bg-primary">{{ data_get($formulario, 'escolaridade.medio', 0) }}</span></td>
    </tr>
    <tr>
        <td>Ensino Técnico</td>
        <td align="right"><span class="badge bg-primary">{{ data_get($formulario, 'escolaridade.tecnico', 0) }}</span></td>
    </tr>
    <tr>
        <td>Ensino Superior</td>
        <td align="right"><span class="badge bg-primary">{{ data_get($formulario, 'escolaridade.superior', 0) }}</span></td>
    </tr>
    <tr>
        <td>Pós-Graduação</td>
        <td align="right"><span class="badge bg-primary">{{ data_get($formulario, 'escolaridade.pos', 0) }}</span></td>
    </tr>
</table>

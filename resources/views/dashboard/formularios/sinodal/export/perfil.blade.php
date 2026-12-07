<table  width="100%">
    <tr>
        <td>Ativos</td>
        <td align="right"><span class="badge bg-primary ">{{ data_get($formulario, 'perfil.ativos', 0) }}</span></td>
    </tr>
    <tr>
        <td>Cooperadores</td>
        <td align="right"><span class="badge bg-primary">{{ data_get($formulario, 'perfil.cooperadores', 0) }}</span></td>
    </tr>
    <tr>
        <td>Menores de 19 anos</td>
        <td align="right"><span class="badge bg-primary">{{ data_get($formulario, 'perfil.menor19', 0) }}</span></td>
    </tr>
    <tr>
        <td>Entre 19-23 anos</td>
        <td align="right"><span class="badge bg-primary">{{ data_get($formulario, 'perfil.de19a23', 0) }}</span></td>
    </tr>
    <tr>
        <td>Entre 24-29 anos</td>
        <td align="right"><span class="badge bg-primary">{{ data_get($formulario, 'perfil.de24a29', 0) }}</span></td>
    </tr>
    <tr>
        <td>Entre 30-35 anos</td>
        <td align="right"><span class="badge bg-primary">{{ data_get($formulario, 'perfil.de30a35', 0) }}</span></td>
    </tr>
    <tr>
        <td>Homens</td>
        <td align="right"><span class="badge bg-primary">{{ data_get($formulario, 'perfil.homens', 0) }}</span></td>
    </tr>
    <tr>
        <td>Mulheres</td>
        <td align="right"><span class="badge bg-primary">{{ data_get($formulario, 'perfil.mulheres', 0) }}</span></td>
    </tr>
</table>

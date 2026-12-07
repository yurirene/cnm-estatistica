<table  width="100%">
    <tr>
        <td>Repasse da ACI</td>
        <td align="right"><span class="badge bg-primary">{{ data_get($formulario, 'aci.repasse') == 'S' ? data_get($formulario, 'aci.valor_repassado', 0) : 0 }}</span></td>
    </tr>
</table>

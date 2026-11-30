<?php

namespace App\DataTables\Instancias;

use App\Helpers\FormHelper;
use App\Models\AcessoExterno;
use App\Models\Local;
use App\Services\Instancias\DiretoriaService;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Html\Button;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class LocalDataTable extends DataTable
{
    protected bool $isTransferencias;
    protected bool $isDiretoria;

    public function __construct(bool $isTransferencias = false, bool $isDiretoria = false)
    {
        $this->isTransferencias = $isTransferencias;
        $this->isDiretoria = $isDiretoria;
    }

    /**
     * Build DataTable class.
     *
     * @param mixed $query Results from query() method.
     * @return \Yajra\DataTables\DataTableAbstract
     */
    public function dataTable($query)
    {
        return datatables()
            ->eloquent($query)
            ->addColumn('action', function ($sql) {
                $diretoria = $sql->diretoria
                    ? json_encode(DiretoriaService::getDiretoriaTabela(
                        $sql->id,
                        DiretoriaService::TIPO_DIRETORIA_LOCAL
                    ))
                    : null;

                return view('includes.actions', [
                    'route' => 'dashboard.locais',
                    'id' => $sql->id,
                    'show' => false,
                    'diretoria' => $diretoria,
                    'transferir' => $this->isTransferencias ? true : false,
                    'nome' => $sql->nome,
                    'origem_nome' => $sql->federacao->nome,
                    'edit' => !$this->isTransferencias,
                    'delete' => !$this->isTransferencias,
                ]);
            })
            ->editColumn('status', function ($sql) {
                return FormHelper::statusFormatado($sql->status, 'Ativo', 'Inativo');
            })
            ->editColumn('regiao_id', function ($sql) {
                return $sql->regiao->nome;
            })
            ->editColumn('estado_id', function ($sql) {
                return $sql->estado->nome;
            })
            ->addColumn('estatistica', function ($sql) {
                $relatorio = $sql->relatorios->sortByDesc('created_at')->first();
                if (!$relatorio) {
                    return 'Sem Relatório';
                }

                return $relatorio->ano_referencia;
            })
            ->editColumn('sinodal_id', function ($sql) {
                return $sql->sinodal->sigla;
            })
            ->editColumn('federacao_id', function ($sql) {
                return $sql->federacao->sigla;
            })
            ->editColumn('diretoria', function ($sql) {
                return $sql->diretoria ? $sql->diretoria->updated_at->format('d/m/Y') : 'Sem Diretoria';
            })
            ->rawColumns(['status']);
    }

    /**
     * Get query source of dataTable.
     *
     * @param \App\Models\Local $model
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function query(Local $model)
    {
        $with = ['diretoria', 'federacao', 'regiao', 'estado', 'sinodal', 'relatorios'];

        if (Auth::user()->admin == true) {
            return $model->newQuery()->with($with);
        }
        return $model->newQuery()
            ->with($with)
            ->when($this->isTransferencias && $this->isDiretoria, function ($query) {
                return $query->where('regiao_id', auth()->user()->regiao_id);
            })
            ->when($this->isTransferencias && !$this->isDiretoria, function ($query) {
                return $query->minhaSinodal();
            })
            ->when(!$this->isTransferencias, function ($query) {
                return $query->minhaFederacao();
            });
    }

    /**
     * Optional method if you want to use html builder.
     *
     * @return \Yajra\DataTables\Html\Builder
     */
    public function html()
    {
        $buttons = [];
        if (!$this->isTransferencias) {
            $buttons[] = Button::make('create')->text('<i class="fas fa-plus"></i> Nova UMP');
        }
        
        return $this->builder()
                    ->setTableId('ump-local-table')
                    ->columns($this->getColumns())
                    ->minifiedAjax()
                    ->dom('Bfrtip')
                    ->orderBy(1)
                    ->buttons([])
                    ->parameters([
                        "language" => [
                            "url" => "/vendor/datatables/portugues.json"
                        ],
                        'buttons' => $buttons
                    ]);
    }

    /**
     * Get columns.
     *
     * @return array
     */
    protected function getColumns()
    {
        return [
            Column::computed('action')
                  ->exportable(false)
                  ->printable(false)
                  ->width(60)
                  ->addClass('text-center')
                  ->title('Ação'),
            Column::make('nome')->title('Nome'),
            Column::make('estatistica')->title('Estatística')->orderable(false)->searchable(false),
            Column::make('diretoria')->title('Att. Diretoria')->orderable(false)->searchable(false),
            Column::make('federacao_id')->title('Federação')->searchable(false),
            Column::make('sinodal_id')->title('Sinodal')->searchable(false),
            Column::make('estado_id')->title('Estado')->searchable(false),
            Column::make('status')->title('Status')->searchable(false),
            Column::make('regiao_id')->title('Região')->searchable(false),
        ];
    }

    /**
     * Get filename for export.
     *
     * @return string
     */
    protected function filename(): string
    {
        return 'UMP_LOCAL_' . date('YmdHis');
    }
}

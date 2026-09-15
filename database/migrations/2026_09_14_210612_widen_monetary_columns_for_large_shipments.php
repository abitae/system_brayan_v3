<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('encomiendas', function (Blueprint $table) {
            $table->decimal('cantidad', 12, 2)->change();
            $table->decimal('monto', 14, 2)->change();
            $table->decimal('monto_descuento', 14, 2)->nullable()->change();
        });

        Schema::table('paquetes', function (Blueprint $table) {
            $table->decimal('cantidad', 12, 2)->change();
            $table->decimal('amount', 14, 2)->change();
            $table->decimal('sub_total', 14, 2)->change();
        });

        Schema::table('cajas', function (Blueprint $table) {
            $table->decimal('monto_apertura', 14, 2)->default(0)->change();
            $table->decimal('monto_cierre', 14, 2)->default(0)->change();
        });

        Schema::table('entry_cajas', function (Blueprint $table) {
            $table->decimal('monto_entry', 14, 2)->default(0)->change();
        });

        Schema::table('exit_cajas', function (Blueprint $table) {
            $table->decimal('monto_exit', 14, 2)->default(0)->change();
        });

        $this->widenDocumentHeaders();
        $this->widenDocumentDetails();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('encomiendas', function (Blueprint $table) {
            $table->decimal('cantidad', 8, 2)->change();
            $table->decimal('monto', 8, 2)->change();
            $table->decimal('monto_descuento', 8, 2)->nullable()->change();
        });

        Schema::table('paquetes', function (Blueprint $table) {
            $table->decimal('cantidad', 8, 2)->change();
            $table->decimal('amount', 8, 2)->change();
            $table->decimal('sub_total', 8, 2)->change();
        });

        Schema::table('cajas', function (Blueprint $table) {
            $table->decimal('monto_apertura', 8, 2)->default(0)->change();
            $table->decimal('monto_cierre', 8, 2)->default(0)->change();
        });

        Schema::table('entry_cajas', function (Blueprint $table) {
            $table->decimal('monto_entry', 8, 2)->default(0)->change();
        });

        Schema::table('exit_cajas', function (Blueprint $table) {
            $table->decimal('monto_exit', 8, 2)->default(0)->change();
        });

        $this->narrowDocumentHeaders();
        $this->narrowDocumentDetails();
    }

    private function widenDocumentHeaders(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            foreach (['mtoOperGravadas', 'mtoIGV', 'totalImpuestos', 'valorVenta', 'subTotal', 'mtoImpVenta'] as $column) {
                $table->decimal($column, 14, 2)->change();
            }

            $table->decimal('monto_descuento', 14, 2)->nullable()->change();
        });

        Schema::table('invoices', function (Blueprint $table) {
            foreach (['mtoOperGravadas', 'mtoIGV', 'totalImpuestos', 'valorVenta', 'subTotal', 'mtoImpVenta'] as $column) {
                $table->decimal($column, 14, 2)->change();
            }

            $table->decimal('setMount', 14, 2)->nullable()->change();
        });

        Schema::table('notes', function (Blueprint $table) {
            foreach (['mtoOperGravadas', 'mtoIGV', 'totalImpuestos', 'mtoImpVenta'] as $column) {
                $table->decimal($column, 14, 2)->change();
            }
        });

        Schema::table('despatches', function (Blueprint $table) {
            foreach (['mtoIGV', 'valorVenta', 'mtoImpVenta', 'setMount'] as $column) {
                $table->decimal($column, 14, 2)->nullable()->change();
            }
        });
    }

    private function widenDocumentDetails(): void
    {
        foreach (['ticket_details', 'invoice_details', 'note_details', 'despatche_details'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->decimal('cantidad', 12, 2)->change();
                $table->decimal('mtoValorUnitario', 16, 4)->change();

                foreach (['mtoValorVenta', 'mtoBaseIgv', 'igv', 'totalImpuestos', 'mtoPrecioUnitario'] as $column) {
                    $table->decimal($column, 14, 2)->change();
                }
            });
        }
    }

    private function narrowDocumentHeaders(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            foreach (['mtoOperGravadas', 'mtoIGV', 'totalImpuestos', 'valorVenta', 'subTotal', 'mtoImpVenta'] as $column) {
                $table->decimal($column, 8, 2)->change();
            }

            $table->decimal('monto_descuento', 8, 2)->nullable()->change();
        });

        Schema::table('invoices', function (Blueprint $table) {
            foreach (['mtoOperGravadas', 'mtoIGV', 'totalImpuestos', 'valorVenta', 'subTotal', 'mtoImpVenta'] as $column) {
                $table->decimal($column, 8, 2)->change();
            }

            $table->decimal('setMount', 8, 2)->nullable()->change();
        });

        Schema::table('notes', function (Blueprint $table) {
            foreach (['mtoOperGravadas', 'mtoIGV', 'totalImpuestos', 'mtoImpVenta'] as $column) {
                $table->decimal($column, 8, 2)->change();
            }
        });

        Schema::table('despatches', function (Blueprint $table) {
            foreach (['mtoIGV', 'valorVenta', 'mtoImpVenta', 'setMount'] as $column) {
                $table->decimal($column, 8, 2)->nullable()->change();
            }
        });
    }

    private function narrowDocumentDetails(): void
    {
        foreach (['ticket_details', 'invoice_details', 'note_details', 'despatche_details'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->decimal('cantidad', 8, 2)->change();
                $table->decimal('mtoValorUnitario', 12, 4)->change();

                foreach (['mtoValorVenta', 'mtoBaseIgv', 'igv', 'totalImpuestos', 'mtoPrecioUnitario'] as $column) {
                    $table->decimal($column, 8, 2)->change();
                }
            });
        }
    }
};

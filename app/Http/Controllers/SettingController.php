<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\CompanySetting;
use App\Models\Warehouse;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

/**
 * Controlador para la configuración global del sistema y la empresa.
 * Gestiona parámetros críticos como series de documentos (facturas, boletas),
 * tasas de impuestos, moneda base, políticas de inventario y el sistema de
 * respaldos (backups) de la base de datos.
 */
class SettingController extends Controller
{
    /**
     * Carga la configuración actual de la empresa, almacenes y categorías.
     * Si no existe una configuración previa, inicializa una con valores por defecto
     * basados en el registro de la empresa del usuario.
     *
     * @return \Inertia\Response Renderiza la vista Settings/Index.
     */
    public function index()
    {
        $settings = CompanySetting::where('company_id', Auth::user()->company_id)->first();

        // Si no existe configuración, crear una por defecto para la empresa
        if (! $settings) {
            $settings = CompanySetting::create([
                'company_id' => Auth::user()->company_id,
                'business_name' => Auth::user()->company->name,
                'ruc' => '',
                'payment_methods' => ['efectivo', 'transferencia', 'tarjeta'],
            ]);
        }

        $warehouses = Warehouse::where('company_id', Auth::user()->company_id)
            ->select('id', 'name', 'address', 'is_active')
            ->get();

        $categories = Category::where('company_id', Auth::user()->company_id)
            ->select('id', 'name', 'description', 'is_active')
            ->get();

        return Inertia::render('Settings/Index', [
            'settings' => $settings,
            'warehouses' => $warehouses,
            'categories' => $categories,
        ]);
    }

    /**
     * Actualiza los parámetros generales de operación del ERP.
     *
     * @param  \Illuminate\Http\Request  $request  Datos de configuración (tasas, series, moneda).
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'business_name' => 'required|string|max:255',
            'ruc' => 'required|string|max:20',
            'address' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'website' => 'nullable|url|max:255',
            'tax_rate' => 'required|numeric|min:0|max:100',
            'tax_included' => 'boolean',
            'invoice_series' => 'required|string|max:10',
            'ticket_series' => 'required|string|max:10',
            'quotation_series' => 'required|string|max:10',
            'purchase_series' => 'required|string|max:10',
            'default_currency' => 'required|string|max:3',
            'exchange_rate' => 'required|numeric|min:0',
            'payment_methods' => 'nullable|array',
            'cashier_commission_rate' => 'required|numeric|min:0|max:100',
            'low_stock_alert' => 'boolean',
            'low_stock_threshold' => 'integer|min:0',
            'allow_negative_stock' => 'boolean',
            'multi_warehouse' => 'boolean',
            'backup_frequency' => 'required|string|in:daily,weekly,monthly',
        ]);

        $settings = CompanySetting::where('company_id', Auth::user()->company_id)->first();

        if (! $settings) {
            $validated['company_id'] = Auth::user()->company_id;
            CompanySetting::create($validated);
        } else {
            $settings->update($validated);
        }

        return redirect()->back()->with('success', 'Configuración actualizada correctamente');
    }

    /**
     * Gestiona la carga y reemplazo del logotipo institucional de la empresa.
     * Elimina el archivo anterior del almacenamiento local para optimizar espacio.
     *
     * @param  \Illuminate\Http\Request  $request  Archivo de imagen validado.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function uploadLogo(Request $request)
    {
        $request->validate([
            'logo' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $settings = CompanySetting::where('company_id', Auth::user()->company_id)->first();

        if ($request->file('logo')) {
            // Eliminar el logo anterior si existe
            if ($settings->logo && Storage::exists($settings->logo)) {
                Storage::delete($settings->logo);
            }

            $path = $request->file('logo')->store('logos', 'public');
            $settings->update(['logo' => $path]);

            return redirect()->back()->with('success', 'Logo actualizado correctamente');
        }

        return redirect()->back()->with('error', 'Error al subir el logo');
    }

    /**
     * Actualiza el tipo de cambio de la moneda base en tiempo real.
     *
     * @param  \Illuminate\Http\Request  $request  Valor numérico del cambio.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function updateExchangeRate(Request $request)
    {
        $request->validate([
            'exchange_rate' => 'required|numeric|min:0',
        ]);

        $settings = CompanySetting::where('company_id', Auth::user()->company_id)->first();
        $settings->update(['exchange_rate' => $request->exchange_rate]);

        return redirect()->back()->with('success', 'Tipo de cambio actualizado correctamente');
    }

    /**
     * Ejecuta un volcado de la base de datos (mysqldump) y lo almacena localmente.
     * Registra la fecha y hora del último respaldo exitoso en la configuración.
     *
     * @return \Illuminate\Http\RedirectResponse Resultado de la ejecución del comando.
     *
     * @throws \Exception Si ocurre un error en la ejecución del comando del sistema.
     */
    public function createBackup()
    {
        try {
            $filename = 'backup_'.Carbon::now()->format('Y_m_d_His').'.sql';
            $path = storage_path('app/backups');

            if (! file_exists($path)) {
                mkdir($path, 0755, true);
            }

            $dbName = env('DB_DATABASE');
            $dbUser = env('DB_USERNAME');
            $dbPass = env('DB_PASSWORD');
            $dbHost = env('DB_HOST');

            $command = sprintf(
                'mysqldump -h %s -u %s -p%s %s > %s/%s',
                $dbHost,
                $dbUser,
                $dbPass,
                $dbName,
                $path,
                $filename
            );

            exec($command);

            // Actualizar la fecha del último backup realizado
            $settings = CompanySetting::where('company_id', Auth::user()->company_id)->first();
            $settings->update(['last_backup_at' => now()]);

            return redirect()->back()->with('success', 'Backup creado correctamente: '.$filename);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Error al crear backup: '.$e->getMessage());
        }
    }

    /**
     * Lista todos los archivos de respaldo disponibles en el servidor.
     *
     * @return \Illuminate\Http\JsonResponse Colección de archivos con tamaño y fecha.
     */
    public function listBackups()
    {
        $path = storage_path('app/backups');

        if (! file_exists($path)) {
            return response()->json(['backups' => []]);
        }

        $files = array_diff(scandir($path), ['.', '..']);
        $backups = [];

        foreach ($files as $file) {
            $filePath = $path.'/'.$file;
            $backups[] = [
                'name' => $file,
                'size' => filesize($filePath),
                'date' => date('Y-m-d H:i:s', filemtime($filePath)),
            ];
        }

        return response()->json(['backups' => $backups]);
    }

    /**
     * Permite la descarga de un archivo de respaldo específico.
     *
     * @param  string  $filename  Nombre del archivo .sql solicitado.
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse| \Illuminate\Http\RedirectResponse
     */
    public function downloadBackup($filename)
    {
        $path = storage_path('app/backups/'.$filename);

        if (! file_exists($path)) {
            return redirect()->back()->with('error', 'Backup no encontrado');
        }

        return response()->download($path);
    }
}

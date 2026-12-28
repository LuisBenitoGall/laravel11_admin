<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\File;
use Carbon\Carbon;

//Models:
use App\Models\Content;
use App\Models\UserColumnPreference;

//Requests:
use App\Http\Requests\ContentFilterRequest;
use App\Http\Requests\ContentStoreRequest;
use App\Http\Requests\ContentUpdateRequest;

//Resources:
use App\Http\Resources\ContentResource;

//Traits:
use App\Traits\ConvertDateTrait;
use App\Traits\HasUserPermissionsTrait;
use App\Traits\LocaleTrait;

class ContentController extends Controller{
    /**
     * 1. Listado de contenidos.
     * 1.1. Data para exportación.
     * 1.2. Data Query.
     * 2. Formulario nuevo contenido.
     * 3. Contenido popover.
     * 3.1. Recargar contenido a BD.
     * 3.2. Generar .json de contenidos.
     * 4. Guardar nuevo contenido.
     * 5. Editar contenido.
     * 6. Actualizar contenido.
     */
    
    use ConvertDateTrait;
    use HasUserPermissionsTrait;
    use LocaleTrait;
    
    private $module = 'settings';
    private $option = 'configuracion';
    protected array $permissions = [];

    public function __construct(){
        if(session('currentCompany')){
            $this->permissions = $this->resolvePermissions([
                'contents.create',
                'contents.destroy',
                'contents.edit',
                'contents.index',
                'contents.search',
                'contents.show',
                'contents.update'
            ]);   
        } 
    }   

    //0.1. Validar content code:
    protected function validateCode(array $arrCode, ?int $ignoreId = null){
        return Validator::make($arrCode, [
            'code' => [
                'required', 'max:255',
                Rule::unique('contents', 'code')->ignore($ignoreId),
                Rule::unique('contents', 'slug')->ignore($ignoreId),
            ],
        ], [
            'code.unique' => __('contenido_nombre_existe'),
        ]);
    }
    
    /**
     * 1. Listado de contenidos.
     */
    public function index(ContentFilterRequest $request){
        //Recargar contenidos en BD:
        //Utilizar sólo para recargar contenidos desde .json a BD.
        //$this->reloadContents();

        $perPage = $request->input('per_page', config('constants.RECORDS_PER_PAGE_DEFAULT_'));

        $contents = $this->dataQuery($request)->paginate($perPage)->onEachSide(1);

        return Inertia::render('Admin/Content/Index', [
            "title" => __($this->option),
            "subtitle" => __('contenidos'),
            "module" => $this->module,
            "slug" => 'contents',
            "contents" => ContentResource::collection($contents),
            "queryParams" => request()->query() ?: null,
            "availableLocales" => LocaleTrait::availableLocales(),
            "permissions" => $this->permissions,
            "columnPreferences" => UserColumnPreference::forUserAndTables(
                auth()->user()->id,
                ['tblContents'] 
            )
        ]);     
    }

    /**
     * 1.1. Data para exportación.
     */
    public function filteredData(ContentFilterRequest $request){
        $contents = $this->dataQuery($request)->get();

        return response()->json([
            'contents' => ContentResource::collection($contents)
        ]);    
    }

    /**
     * 1.2. Data Query.
     */
    private function dataQuery(ContentFilterRequest $request){
        $query = Content::query();

        // Filtros dinámicos
        $filters = [
            'name' => fn($q, $v) => $q->where('name', 'like', "%$v%"),
            'code' => fn($q, $v) => $q->where('code', 'like', "%$v%")
        ];

        foreach($filters as $key => $callback){
            if ($request->filled($key)) {
                $callback($query, $request->input($key));
            }
        }

        // Filtros por rangos de fechas dinámicos
        $dateFilters = [
            'created_at' => ['date_from', 'date_to']
        ];

        foreach ($dateFilters as $column => [$fromKey, $toKey]) {
            $from = $request->input($fromKey);
            $to = $request->input($toKey);

            if ($from && $to) {
                $query->whereBetween($column, ["$from 00:00:00", "$to 23:59:59"]);
            } elseif ($from) {
                $query->where($column, '>=', "$from 00:00:00");
            } elseif ($to) {
                $query->where($column, '<=', "$to 23:59:59");
            }
        }

        // Ordenación
        $sortField = $request->input('sort_field', 'status');
        $sortDirection = $request->input('sort_direction', 'DESC');
        $allowedSortFields = ['name', 'code'];

        if(!in_array($sortField, $allowedSortFields)){
            $sortField = 'name';
        }        

        return $query->orderBy($sortField, $sortDirection);
    }

    /**
     * 2. Formulario nuevo contenido.
     */
    public function create(){
        return Inertia::render('Admin/Content/Create', [
            "title" => __($this->option),
            "subtitle" => __('contenido_nuevo'),
            "module" => $this->module,
            "slug" => 'contents',
            "availableLocales" => LocaleTrait::availableLocales(),
            "permissions" => $this->permissions
        ]);     
    }

    /**
     * 3. Contenido popover.
     */
    public function info($code){
        $path = storage_path('json/contents.json');

        if (!is_file($path)) {
            return response()->json(['error' => __('archivo_no_encontrado')], 404);
        }

        $json = Cache::remember('contents_json', 3600, function () use ($path) {
            $raw = file_get_contents($path);
            $rows = json_decode($raw, true);
            if (!str_starts_with(ltrim($raw), '[') || !is_array($rows) || !array_is_list($rows)) {
                abort(500, __('error_generico'));
            }
            return $rows;
        });

        $content = collect($json)->first(fn ($row) => ($row['code'] ?? null) === $code && ($row['status'] ?? true));
        if (!$content) {
            return response()->json(['title' => false, 'excerpt' => false], 404);
        }

        $title = $this->translations($content['title'] ?? null);
        $excerpt = $this->translations($content['excerpt'] ?? null);

        $locale = session('locale', app()->getLocale());
        $titleText = $title[$locale] ?? collect($title)->filter()->first() ?? false;
        $excerptText = $excerpt[$locale] ?? collect($excerpt)->filter()->first() ?? false;

        return response()->json([
            'title' => $titleText,
            'excerpt' => $excerptText,
        ]);
    }

    /**
     * 3.1. Recargar contenido a BD.
     */
    private function reloadContents(): void {
        $path = storage_path('json/contents.json');   

        if(! file_exists($path)){
            throw new \RuntimeException("El fichero contents.json no existe en {$path}");
        }

        $contents = json_decode(file_get_contents($path), true);
        if(! is_array($contents)){
            throw new \RuntimeException("El JSON no contiene un array válido de contenidos");
        }

        //Reseteamos la tabla de contenidos:
        Schema::disableForeignKeyConstraints();
        DB::table('contents')->truncate(); 
        Schema::enableForeignKeyConstraints();

        DB::transaction(function () use ($contents) {
            foreach ($contents as $item) {
                // Si tu JSON incluye directamente los campos de la tabla:
                Content::create([
                    'name'          => $item['name']          ?? null,
                    'code'          => $item['code']          ?? null,
                    'referrer'      => $item['referrer']      ?? null,
                    'type'          => $item['type']          ?? null,
                    'title'         => $item['title']         ?? null,
                    'slug'          => $item['slug']          ?? null,
                    'excerpt'       => $item['excerpt']       ?? null,
                    'content'       => $item['content']       ?? null,
                    'tags'          => $item['tags']          ?? null,
                    'links'         => $item['links']         ?? null,
                    'video'         => $item['video']         ?? null,
                    'classes'       => $item['classes']       ?? null,
                    'status'        => $item['status']        ?? 1,
                    'observations'  => $item['observations']  ?? null,
                    'published_at'  => $item['published_at']  ?? null,
                    'published_end' => $item['published_end'] ?? null,
                    'created_by'    => $item['user_id']       ?? Auth::user()->id,
                    'updated_by'    => $item['user_id']       ?? Auth::user()->id,
                    'created_at'    => $item['created_at']    ?? now(),
                    'updated_at'    => $item['updated_at']    ?? now(),
                ]);
            }
        });
    }

    /**
     * 3.2. Generar .json de contenidos.
     */
    public function jsonContents(): void
    {
        $json = json_encode(Content::active()->get(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $path = storage_path('json/contents.json');
        File::ensureDirectoryExists(dirname($path));
        $temporary = $path.'.'.Str::uuid().'.tmp';
        try {
            if (File::put($temporary, $json) !== strlen($json) || !File::move($temporary, $path)) {
                throw new \RuntimeException('contents.json');
            }
        } finally {
            if (is_file($temporary)) {
                File::delete($temporary);
            }
        }
    }

    private function persist(Content $content, bool $delete = false): void
    {
        DB::transaction(function () use ($content, $delete) {
            $saved = $delete ? $content->delete() : $content->save();
            if (!$saved) {
                throw new \RuntimeException('contents');
            }
            $this->jsonContents();
        });
        Cache::forget('contents_json');
    }

    private function translations(mixed $value): array
    {
        if (is_string($value) && str_starts_with($value, 'a:')) {
            $value = unserialize($value, ['allowed_classes' => false]);
        }

        return is_array($value) ? $value : [];
    }

    /**
     * 4. Guardar nuevo contenido.
     */
    public function store(ContentStoreRequest $request){
        $code = Str::slug($request->name);
        $arrCode = ['code' => $code];
        //Validamos el código:
        $validateCode = $this->validateCode($arrCode);
        if($validateCode->fails()){
            return redirect()->route('contents.create')
                ->withErrors($validateCode)
                ->withInput();
        }  

        $status = filter_var($request->status, FILTER_VALIDATE_BOOLEAN)? 1:0;

        $content = new Content;
        $content->name = $request->input('name');
        $content->slug = Str::slug($request->input('name'));
        $content->code = $code;
        $content->type = $request->input('type');
        $content->created_by = Auth::user()->id;
        $content->updated_by = Auth::user()->id;
        $content->status = $status;
        $this->persist($content);

        return redirect()->route('contents.edit', $content->id)
            ->with('msg', __('contenido_creado_msg'));
    }

    /**
     * 5. Editar contenido.
     */
    public function edit(Content $content){
        $locale = LocaleTrait::languages(session('locale', app()->getLocale()));  

        $empty = array_fill_keys(LocaleTrait::availableLocales(), '');
        $titles = array_merge($empty, $this->translations($content->title));
        $tags = array_merge($empty, $this->translations($content->tags));
        $excerpts = array_merge($empty, $this->translations($content->excerpt));
        $contents = array_merge($empty, $this->translations($content->content));

        //Formateo de datos:
        $content->formatted_created_at = Carbon::parse($content->created_at)->format($locale[4].' H:i:s');
        $content->formatted_updated_at = Carbon::parse($content->updated_at)->format($locale[4].' H:i:s');  

        $content->created_by_name = optional($content->createdBy)->full_name ?? false;
        $content->updated_by_name = optional($content->updatedBy)->full_name ?? false;

        return Inertia::render('Admin/Content/Edit', [
            "title" => __($this->option),
            "subtitle" => __('contenido_editar').' '.ucwords($content->name),
            "module" => $this->module,
            "slug" => 'contents',
            "availableLocales" => LocaleTrait::availableLocales(),
            "content_" => $content,
            "titles" => $titles,
            "tags" => $tags,
            "excerpts" => $excerpts,
            "contents" => $contents,
            "msg" => session('msg'),
            "alert" => session('alert'),
            "permissions" => $this->permissions
        ]);
    }

    /**
     * 6. Actualizar contenido.
     */
    public function update(ContentUpdateRequest $request, Content $content){
        $locale = LocaleTrait::languages(session('locale', app()->getLocale()));

        $code = Str::slug($request->name);
        $arrCode = ['code' => $code];
        //Validamos el código:
        $validateCode = $this->validateCode($arrCode, $content->id);
        if($validateCode->fails()){
            return redirect()->route('contents.create')
                ->withErrors($validateCode)
                ->withInput();
        }  

        //Tratamiento de fechas:
        $rawStart = $request->input('published_at');
        $publishedAt = $rawStart !== ''
            ? ($locale[0] !== 'en'
                ? $this->convertDate($rawStart, false)
                : $rawStart
            )
            : null;

        $rawEnd = $request->input('published_end');
        $publishedEnd = $rawEnd !== ''
            ? ($locale[0] !== 'en'
                ? $this->convertDate($rawEnd, false)
                : $rawEnd
            )
            : null;

        //Inyectamos las fechas ya convertidas en el request
        $request->merge([
            'published_at'  => $publishedAt,
            'published_end' => $publishedEnd,
        ]);

        //Validación:
        $validated = $request->validated();

        //Contenido multiidioma:
        $arrTitles = [];
        $arrTags = [];
        $arrExcerpts = [];
        $arrContents = [];

        foreach(LocaleTrait::availableLocales() as $lang){
            $title = 'title_'.$lang;
            $tags = 'tags_'.$lang;
            $excerpt = 'excerpt_'.$lang;
            $content_ = 'content_'.$lang;

            $arrTitles[$lang] = $request->input($title);
            $arrTags[$lang] = $request->input($tags);
            $arrExcerpts[$lang] = $request->input($excerpt);
            $arrContents[$lang] = $request->input($content_);
        }

        $content->name = $request->input('name');
        $content->slug = Str::slug($request->input('name'));
        $content->code = $code;
        $content->title = $arrTitles;
        $content->tags = $arrTags;
        $content->excerpt = $arrExcerpts;
        $content->content = $arrContents;
        $content->status = filter_var($request->status, FILTER_VALIDATE_BOOLEAN)? 1:0;
        $content->observations = $request->observations;
        $content->published_at = $publishedAt;
        $content->published_end = $publishedEnd;
        $content->updated_by = Auth::user()->id;
        $this->persist($content);

        return redirect()->route('contents.edit', $content->id)
            ->with('msg', __('contenido_actualizado_msg'));
    }

    /**
     * 7. Eliminar contenido.
     */
    public function destroy(Content $content){
        $this->persist($content, true);

        return redirect()->route('contents.index')->with('msg', __('contenido_eliminado'));
    }

    /**
     * 8. Actualizar estado.
     */
    public function status(Request $request){
        $content = Content::find($request->id);

        if(!$content){
            return response()->json(['error' => __('contenido_no_encontrado')], 404);
        }
        
        $content->status = !$content->status;
        $this->persist($content);

        return response()->json([
            'success' => true,
            'message' => __('estado_actualizado_ok'),
            'new_status' => $content->status
        ]);
    }
}

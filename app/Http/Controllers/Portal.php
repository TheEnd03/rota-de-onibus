<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Roads;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class Portal
{
    public const STATUSES = ['pending' => 'Aguardando', 'received' => 'Recebido', 'active' => 'Em atendimento', 'closed' => 'Encerrado'];
    private const NEXT = ['pending' => 'received', 'received' => 'active', 'active' => 'closed'];

    public function loginForm()
    {
        return view('auth', ['token' => null]);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string|max:128']);
        $credentials['email'] = Str::lower($credentials['email']);
        if (!Auth::attempt($credentials)) {
            throw ValidationException::withMessages(['email' => 'E-mail ou senha inválidos.']);
        }
        $request->session()->regenerate();
        return redirect()->intended('/');
    }

    public function register(Request $request)
    {
        $request->merge(['email' => Str::lower((string) $request->input('email'))]);
        $data = $request->validate([
            'name' => 'required|string|max:120', 'email' => 'required|email|max:254|unique:users,email',
            'password' => 'required|string|min:10|max:128|confirmed', 'role' => 'required|in:student,company',
        ]);
        Auth::login(User::create($data));
        $request->session()->regenerate();
        return redirect('/');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/entrar');
    }

    public function sendReset(Request $request)
    {
        $input = $request->validate(['email' => 'required|email|max:254']);
        Password::sendResetLink(['email' => Str::lower($input['email'])]);
        return back()->with('notice', 'Se o endereço estiver cadastrado, a recuperação será solicitada.');
    }

    public function resetForm(Request $request, string $token)
    {
        return view('auth', ['token' => $token, 'email' => $request->query('email', '')]);
    }

    public function reset(Request $request)
    {
        $input = $request->validate(['token' => 'required|string', 'email' => 'required|email',
            'password' => 'required|string|min:10|max:128|confirmed']);
        $input['email'] = Str::lower($input['email']);
        $result = Password::reset($input, function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            event(new \Illuminate\Auth\Events\PasswordReset($user));
        });
        if ($result !== Password::PasswordReset) {
            throw ValidationException::withMessages(['email' => 'Link inválido ou expirado.']);
        }
        return redirect('/entrar')->with('notice', 'Senha redefinida.');
    }

    public function home(Request $request)
    {
        if ($request->user()->role === 'guard') return redirect('/chamados');
        $favorites = DB::table('favorites')->where('user_id', $request->user()->id)->pluck('line_id')->all();
        $lines = DB::table('lines')->join('users', 'users.id', '=', 'lines.company_id')
            ->select('lines.*', 'users.name as operator')->where('published', true)->orderBy('lines.name')->get();
        foreach ($lines as $line) {
            $line->terminals = collect(json_decode($line->stops, true))
                ->filter(fn ($stop) => $stop['terminal'] ?? false)->pluck('name');
        }
        $terminalsOnly = $request->boolean('terminais');
        if ($terminalsOnly) $lines = $lines->filter(fn ($line) => $line->terminals->isNotEmpty());
        return view('home', [
            'lines' => $lines->sortByDesc(fn ($line) => in_array($line->id, $favorites)),
            'favorites' => $favorites, 'terminalsOnly' => $terminalsOnly,
        ]);
    }

    public function reminders(Request $request)
    {
        $this->requireRole($request, 'student');
        return view('reminders', [
            'lines' => DB::table('lines')->where('published', true)->orderBy('name')->get(['id', 'name']),
            'reminders' => $this->reminderQuery($request)->get()->keyBy('direction'),
        ]);
    }

    public function reminderData(Request $request)
    {
        $this->requireRole($request, 'student');
        return response()->json([
            'account' => $request->user()->id,
            'reminders' => $this->reminderQuery($request)->where('lines.published', true)->get(),
        ])->header('Cache-Control', 'no-store');
    }

    public function saveReminder(Request $request, string $direction)
    {
        $this->requireRole($request, 'student');
        $input = $request->validate([
            'line_id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('lines', 'id')->where('published', true)],
            'departure' => 'required|date_format:H:i',
            'minutes_before' => 'required|integer|between:0,120',
        ]);
        DB::table('trip_reminders')->upsert([
            $input + ['user_id' => $request->user()->id, 'direction' => $direction],
        ], ['user_id', 'direction'], ['line_id', 'departure', 'minutes_before']);
        return back()->with('notice', 'Lembrete salvo.');
    }

    public function removeReminder(Request $request, string $direction)
    {
        $this->requireRole($request, 'student');
        DB::table('trip_reminders')->where('user_id', $request->user()->id)->where('direction', $direction)->delete();
        return back()->with('notice', 'Lembrete removido.');
    }

    private function reminderQuery(Request $request)
    {
        return DB::table('trip_reminders')->join('lines', 'lines.id', '=', 'trip_reminders.line_id')
            ->where('trip_reminders.user_id', $request->user()->id)
            ->select('trip_reminders.direction', 'trip_reminders.departure', 'trip_reminders.minutes_before',
                'trip_reminders.line_id', 'lines.name as line_name');
    }

    public function line(Request $request, int $id)
    {
        $line = DB::table('lines')->where('id', $id)->first();
        abort_unless($line && ($line->published || $line->company_id === $request->user()->id), 404);
        $stops = json_decode($line->stops, true);
        $selectedStop = $request->integer('parada', count($stops) - 1);
        return view('line', [
            'line' => $line, 'stops' => $stops,
            'geometry' => json_decode($line->geometry, true),
            'selectedStop' => array_key_exists($selectedStop, $stops) ? $selectedStop : count($stops) - 1,
        ]);
    }

    public function stops(Request $request)
    {
        $this->requireRole($request, 'student');
        $lines = DB::table('lines')->join('users', 'users.id', '=', 'lines.company_id')
            ->where('lines.published', true)->orderBy('lines.name')
            ->get(['lines.id', 'lines.name', 'lines.schedule', 'lines.stops', 'users.name as operator']);
        $groups = [];
        foreach ($lines as $line) {
            foreach (json_decode($line->stops, true) as $index => $stop) {
                $key = hash('sha256', Str::slug($stop['name']).'|'.sprintf('%.4F,%.4F', $stop['lat'], $stop['lng']));
                $groups[$key] ??= ['name' => $stop['name'], 'terminal' => false, 'lines' => [], 'risks' => []];
                $groups[$key]['terminal'] = $groups[$key]['terminal'] || ($stop['terminal'] ?? false);
                $groups[$key]['risks'][] = $stop['wait_risk'] ?? 'unknown';
                $groups[$key]['lines'][$line->id] ??= ['line' => $line, 'stopIndex' => $index];
            }
        }
        $selectedKey = $request->string('parada')->toString();
        $selected = $groups[$selectedKey] ?? null;
        if ($selected) {
            $risks = array_unique($selected['risks']);
            $selected['risk'] = in_array('attention', $risks, true) ? 'attention'
                : (array_values($risks) === ['low'] ? 'low' : 'unknown');
        }
        return view('stops', [
            'stops' => collect($groups)->sortBy('name'), 'selectedKey' => $selectedKey, 'selected' => $selected,
        ]);
    }

    public function favorite(Request $request, int $id)
    {
        $this->requireRole($request, 'student');
        abort_unless(DB::table('lines')->where('id', $id)->where('published', true)->exists(), 404);
        $values = ['user_id' => $request->user()->id, 'line_id' => $id];
        if ($request->boolean('save')) DB::table('favorites')->insertOrIgnore($values);
        else DB::table('favorites')->where($values)->delete();
        return back();
    }

    public function incident(Request $request, int $id)
    {
        $this->requireRole($request, 'student');
        $line = DB::table('lines')->where('id', $id)->where('published', true)->first();
        abort_unless($line, 404);
        $input = $request->validate(['lat' => 'required|numeric|between:-2.8,-2.3', 'lng' => 'required|numeric|between:-44.6,-43.9']);
        $protocol = (string) Str::uuid();
        DB::table('incidents')->insert([
            'protocol' => $protocol, 'user_id' => $request->user()->id, 'line_id' => $id,
            'line_name' => $line->name, 'position' => json_encode([(float) $input['lat'], (float) $input['lng']]),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        return redirect('/chamados')->with('notice', 'Chamado enviado à central simulada. Protocolo '.$protocol);
    }

    public function incidents(Request $request)
    {
        $role = $request->user()->role;
        abort_unless(in_array($role, ['student', 'guard'], true), 403);
        $query = DB::table('incidents')->latest('id');
        if ($role === 'student') $query->where('user_id', $request->user()->id);
        return view('incidents', ['incidents' => $query->limit(100)->get(), 'statuses' => self::STATUSES, 'next' => self::NEXT]);
    }

    public function updateIncident(Request $request, int $id)
    {
        $this->requireRole($request, 'guard');
        $input = $request->validate(['status' => 'required|in:received,active,closed']);
        $previous = array_search($input['status'], self::NEXT, true);
        $changed = DB::table('incidents')->where('id', $id)->where('status', $previous)
            ->update(['status' => $input['status'], 'updated_at' => now()]);
        return back()->with('notice', $changed ? 'Situação atualizada.' : 'O chamado já foi atualizado ou não está disponível.');
    }

    public function company(Request $request)
    {
        $this->requireRole($request, 'company');
        return view('company', [
            'lines' => DB::table('lines')->where('company_id', $request->user()->id)->orderBy('name')->get(),
            'editing' => null,
        ]);
    }

    public function edit(Request $request, int $id)
    {
        $line = $this->ownedLine($request, $id);
        return view('company', ['lines' => collect(), 'editing' => $line]);
    }

    public function saveLine(Request $request, Roads $roads, ?int $id = null)
    {
        $this->requireRole($request, 'company');
        $existing = $id === null ? null : $this->ownedLine($request, $id);
        $input = $request->validate(['name' => 'required|string|max:120', 'schedule' => 'required|string|max:180',
            'stops' => 'required|string|max:2500']);
        $stops = [];
        foreach (preg_split('/\R/u', trim($input['stops'])) as $line) {
            if (trim($line) === '') continue;
            $parts = array_map('trim', explode('|', $line));
            if (count($parts) < 4 || count($parts) > 6 || $parts[0] === '' || mb_strlen($parts[0]) > 100 ||
                !is_numeric($parts[1]) || !is_numeric($parts[2]) ||
                $parts[1] < -2.8 || $parts[1] > -2.3 || $parts[2] < -44.6 || $parts[2] > -43.9 ||
                !in_array($parts[3], ['low', 'attention', 'unknown'], true)) {
                throw ValidationException::withMessages(['stops' => 'Revise o nome, coordenadas, risco e indicação de terminal de cada parada.']);
            }
            $options = array_map('strtolower', array_slice($parts, 4));
            $waiting = array_values(array_diff($options, ['terminal']));
            $waitRisk = $waiting[0] ?? 'espera=unknown';
            if (count($options) !== count(array_unique($options)) || count($waiting) > 1 ||
                !in_array($waitRisk, ['espera=low', 'espera=attention', 'espera=unknown'], true)) {
                throw ValidationException::withMessages(['stops' => 'Use “terminal” e/ou “espera=low”, “espera=attention” ou “espera=unknown”.']);
            }
            $stops[] = ['name' => $parts[0], 'lat' => (float) $parts[1], 'lng' => (float) $parts[2],
                'risk' => $parts[3], 'terminal' => in_array('terminal', $options, true),
                'wait_risk' => substr($waitRisk, strlen('espera='))];
        }
        if (count($stops) < 2 || count($stops) > 12) {
            throw ValidationException::withMessages(['stops' => 'Informe de 2 a 12 paradas.']);
        }
        try {
            $geometry = $roads->calculate($stops);
        } catch (Throwable $error) {
            report($error);
            throw ValidationException::withMessages(['stops' => 'Não foi possível traçar a linha pelas ruas. Confira as coordenadas e tente novamente.']);
        }
        $simulationSeconds = $existing ? (json_decode($existing->geometry, true)['simulationSeconds'] ?? null) : null;
        if ($simulationSeconds !== null) $geometry['simulationSeconds'] = $simulationSeconds;
        $values = ['name' => $input['name'], 'schedule' => $input['schedule'], 'stops' => json_encode($stops),
            'geometry' => json_encode($geometry), 'published' => false, 'updated_at' => now()];
        if ($id === null) {
            $id = DB::table('lines')->insertGetId($values + ['company_id' => $request->user()->id, 'created_at' => now()]);
        } else {
            DB::table('lines')->where('id', $id)->update($values);
        }
        return redirect('/empresa/linhas/'.$id)->with('notice', 'Rascunho salvo. Confira o mapa antes de publicar.');
    }

    public function publish(Request $request, int $id)
    {
        $this->ownedLine($request, $id);
        DB::table('lines')->where('id', $id)->update(['published' => true, 'updated_at' => now()]);
        return redirect('/empresa')->with('notice', 'Linha publicada.');
    }

    private function ownedLine(Request $request, int $id): object
    {
        $this->requireRole($request, 'company');
        $line = DB::table('lines')->where('id', $id)->where('company_id', $request->user()->id)->first();
        abort_unless($line, 404);
        return $line;
    }

    private function requireRole(Request $request, string $role): void
    {
        abort_unless($request->user()->role === $role, 403);
    }
}

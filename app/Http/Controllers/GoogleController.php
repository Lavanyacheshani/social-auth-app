namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;
use Google_Client;
use Google_Service_Calendar;
use Google_Service_Gmail;
use Google_Service_Tasks;

class GoogleController extends Controller
{
    public function redirectToGoogle() {
        return Socialite::driver('google')
            ->scopes([
                'openid',
                'profile',
                'email',
                'https://www.googleapis.com/auth/calendar.readonly',
                'https://www.googleapis.com/auth/gmail.readonly',
                'https://www.googleapis.com/auth/tasks.readonly'
            ])
            ->redirect();
    }

    public function handleGoogleCallback() {
        $user = Socialite::driver('google')->stateless()->user();

        // Save token in session
        session([
            'google_token' => $user->token,
            'google_refresh' => $user->refreshToken,
        ]);

        return redirect()->route('home');
    }

    public function home(Request $request) {
        $token = session('google_token');

        $client = new Google_Client();
        $client->setAccessToken($token);

        // Calendar
        $calendarService = new Google_Service_Calendar($client);
        $events = $calendarService->events->listEvents('primary')->getItems();

        // Gmail
        $gmailService = new Google_Service_Gmail($client);
        $messages = $gmailService->users_messages->listUsersMessages('me', ['maxResults' => 5])->getMessages();

        // Tasks
        $tasksService = new Google_Service_Tasks($client);
        $tasks = $tasksService->tasks->listTasks('@default')->getItems();

        return view('home', compact('events', 'messages', 'tasks'));
    }
}

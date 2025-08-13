<?php

namespace App\Http\Controllers;

use App\Events\OurExampleEvent;
use App\Models\Follow;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;


class UserController extends Controller
{
    public function loginApi(Request $request) {
        $incomingFields = $request->validate([
            "username" => "required",
            "password" => "required"
        ]);

        if (auth()->attempt($incomingFields)) {
            $user = User::where("username", $incomingFields["username"])->first();
            $token = $user->createToken("echometokken")->plainTextToken;
            return $token;
        }

        return "";
    }


    public function storeAvatar(Request $request) {
        $request->validate([
            "avatar" => "required|image|max:3000"
        ]);

        $manager = new ImageManager(new Driver());
        $image = $manager->read($request->file("avatar"));
        $imgData = $image->cover(120, 120)->toJpeg();

        $user = auth()->user();
        $filename = $user->id . "-" . uniqid() . ".jpg";

        Storage::disk("public")->put("avatars/" . $filename, $imgData);

        $oldAvatar = $user->avatar;

        $user->avatar = $filename;
        $user->save();

        if ($oldAvatar != "/fallback-avatar.jpg") {
            Storage::disk("public")->delete(str_replace("/storage/", "", $oldAvatar));
        }

        return back()->with("success", "Uploaded new Avatar successfully");
    }

    public function showAvatarForm() {
        return view("avatar-form");
    }

    private function getSharedData($user) {
        $currentlyFollowing = 0;

        if (auth()->check()) {
            $currentlyFollowing = Follow::where([["user_id", "=", auth()->user()->id], ["followeduser", "=", $user->id]])->count();
        }

        View::share("sharedData", [
            "avatar" => $user->avatar,
            "username" => $user->username,
            "postCount" => $user->posts()->count(),
            "currentlyFollowing" => $currentlyFollowing,
            "followerCount" => $user->followers()->count(),
            "followingCount" => $user->followingTheseUsers()->count(),
        ]);
    }

    public function profile(User $user) {
        $this->getSharedData($user);

        return view("profile-posts", [
            "posts" => $user->posts()->get(),
        ]);
    }

    public function profileFollowers(User $user) {
        $this->getSharedData($user);

        return view("profile-followers", [
            "followers" => $user->followers()->latest()->get(),
            "posts" => $user->posts()->get(),
        ]);
    }

    public function profileFollowings(User $user) {
        $this->getSharedData($user);
        return view("profile-followings", [
            "followings" => $user->followingTheseUsers()->latest()->get(),
            "posts" => $user->posts()->get(),
        ]);
    }

    public function logout() {
        event(new OurExampleEvent(["username" => auth()->user()->username, "action" => "logout"]));
        auth()->logout();
        return redirect("/")->with("success", "You have succesfully logout.");
    }

    public function showCorrectHomePage() {
        if (auth()->check()) {
            return view("homepage-feed", [
                "posts" => auth()->user()->feedPosts()->latest()->paginate(4)
            ]);
        }
        else {
            $postCount = Cache::remember('postCount', 20, function () {
                return Post::count();
            });
            return view("homepage", [
                "postCount" => $postCount
            ]);
        }
    }

    public function login(Request $request) {
        $incomingFields = $request->validate([
            "loginusername" => "required",
            "loginpassword" => "required"
        ]);

        if(auth()->attempt(["username" => $incomingFields["loginusername"], "password" => $incomingFields["loginpassword"]])) {
            $request->session()->regenerate();
            event(new OurExampleEvent(["username" => auth()->user()->username, "action" => "login"]));

            return redirect("/")->with("success", "You have succesfully logged in.");
        }
        else {
            return redirect("/")->with("failure", "Invalid login.");
        }
    }


    public function register(Request $request) {
        $incomingFields = $request->validate([
            "username" => "required|min:3|max:20|unique:users,username",
            "email" => "required|email|unique:users,email",
            "password" => "required|min:8|confirmed",
        ]);

        $user = User::create($incomingFields);
        auth()->login($user);
        return redirect("/")->with("success", "Thank you for creating an account");
    } 
}

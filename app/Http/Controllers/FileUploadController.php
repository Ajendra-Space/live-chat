<?php

namespace App\Http\Controllers;

use App\Models\UploadedFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class FileUploadController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'files' => ['required', 'array', 'max:3'],
            'files.*' => ['file', 'mimes:pdf,jpg,jpeg,png,docx', 'max:5120'],
        ]);

        $user = Auth::user();

        $saved = [];

        foreach ($request->file('files') as $file) {
            $path = $file->store('uploads', 'public');

            $record = UploadedFile::create([
                'user_id' => $user->id,
                'original_name' => $file->getClientOriginalName(),
                'path' => $path,
                'size' => $file->getSize(),
                'uploaded_at' => now(),
            ]);

            $saved[] = [
                'id' => $record->id,
                'name' => $record->original_name,
                'size' => $record->size,
                'path' => $record->path,
            ];
        }

        return response()->json([
            'status' => 'ok',
            'files' => $saved,
        ]);
    }
}



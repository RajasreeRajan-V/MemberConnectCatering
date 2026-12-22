<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CertificateSetting;
use App\Models\MemberProfile;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CertificateSettingController extends Controller
{
    /**
     * Display the certificate logo and 3 signatories configuration form.
     */
    public function index()
    {
        $setting = CertificateSetting::current();
        return view('admin.certificate-settings', compact('setting'));
    }

    /**
     * Render a sample certificate preview (HTML for iframe or PDF stream).
     */
    public function preview(Request $request)
    {
        $setting = CertificateSetting::current();
        $render  = $setting->resolveRenderData();

        $sampleProfile = new MemberProfile([
            'membership_id' => 'KCA-001-M01',
            'joined_date'   => now()->toDateString(),
        ]);
        $sampleProfile->setRelation('user', new \App\Models\User(['name' => 'Member Name']));
        $sampleProfile->setRelation('zone', new \App\Models\Zone(['name' => 'Zone 01']));
        $sampleProfile->setRelation('unit', new \App\Models\Unit(['name' => 'Aluva']));
        $sampleProfile->setRelation('district', new \App\Models\District(['name' => 'Ernakulam']));

        $data = [
            'profile' => $sampleProfile,
            'logo'    => $render['logo'],
            'setting' => $setting,
            'sigs'    => $render['sigs'],
        ];

        if ($request->query('format') === 'html' || !extension_loaded('gd')) {
            return view('certificates.membership', $data);
        }

        try {
            return Pdf::loadView('certificates.membership', $data)
                ->setPaper('a4', 'landscape')
                ->stream('certificate-preview.pdf');
        } catch (\Throwable $e) {
            return view('certificates.membership', $data);
        }
    }

    /**
     * Persist certificate logo, association footer name, and 3 signatory names/signatures.
     */
    public function update(Request $request)
    {
        $request->validate([
            'sign_1_name'      => 'nullable|string|max:120',
            'sign_1_title'     => 'nullable|string|max:120',
            'sign_1_subtitle'  => 'nullable|string|max:120',
            'sign_1_image'     => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
            'sign_2_name'      => 'nullable|string|max:120',
            'sign_2_title'     => 'nullable|string|max:120',
            'sign_2_subtitle'  => 'nullable|string|max:120',
            'sign_2_image'     => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
            'sign_3_name'      => 'nullable|string|max:120',
            'sign_3_title'     => 'nullable|string|max:120',
            'sign_3_subtitle'  => 'nullable|string|max:120',
            'sign_3_image'     => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
        ]);

        $setting = CertificateSetting::first();
        if (!$setting) {
            $setting = new CertificateSetting();
            $setting->association_name = 'CATERO MEMBER ASSOCIATION';
        }

        foreach ([1, 2, 3] as $idx) {
            $setting->{"sign_{$idx}_name"}     = $request->input("sign_{$idx}_name");
            $setting->{"sign_{$idx}_title"}    = $request->input("sign_{$idx}_title");
            $setting->{"sign_{$idx}_subtitle"} = $request->input("sign_{$idx}_subtitle");

            $imgCol = "sign_{$idx}_image";
            if ($request->boolean("remove_sign_{$idx}") && $setting->{$imgCol}) {
                Storage::disk('public')->delete($setting->{$imgCol});
                $setting->{$imgCol} = null;
            }
            if ($request->hasFile("sign_{$idx}_image")) {
                if ($setting->{$imgCol}) {
                    Storage::disk('public')->delete($setting->{$imgCol});
                }
                $setting->{$imgCol} = $request->file("sign_{$idx}_image")->store('certificate', 'public');
            }
        }

        $setting->save();

        return back()->with('success', 'Certificate settings updated successfully.');
    }
}

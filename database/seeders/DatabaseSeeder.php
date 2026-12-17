<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        // User::factory()->create([
        //     'name' => 'Test User',
        //     'email' => 'test@example.com',
        // ]);
        //Insert Admin Roles
        if (!DB::table('mast_admin_roles')->exists()) {
            DB::table('mast_admin_roles')->insert([
                ['id' => 1, 'short_code'=>'A', 'title' => 'Admin', 'status'=>1, 'created_at' => now()],
                ['id' => 2, 'short_code'=>'E', 'title' => 'Employee', 'status'=>1, 'created_at' => now()],
                ['id' => 3, 'short_code'=>'C', 'title' => 'Contractor', 'status'=>1, 'created_at' => now()],
            ]);
        }
        //Insert mast_invoice_brands
        if (!DB::table('mast_invoice_brands')->exists()) {
            DB::table('mast_invoice_brands')->insert([
                ['id' => 1, 'brand_name' => 'Happy Bays', 'brand_logo'=>'images/invoice-brands/happy-bays-logo.webp', 'status'=>1, 'sms_sender'=>'+13682102323', 'created_at' => now()],
                ['id' => 2, 'brand_name' => 'Calgary Car Detailing', 'brand_logo'=>'images/invoice-brands/calgary-car-logo.webp', 'status'=>1, 'sms_sender'=>'+13682102525', 'created_at' => now()],
                ['id' => 3, 'brand_name' => 'Calgary Window Tinting', 'brand_logo'=>'images/invoice-brands/calgary-logo.png', 'status'=>1, 'sms_sender'=>'+1368-2102121', 'created_at' => now()],
            ]);
        }

        //Insert mast_invoice_brand_details
        if (!DB::table('mast_invoice_brand_details')->exists()) {
            DB::table('mast_invoice_brand_details')->insert([
                ['id' => 1, 'mast_invoice_brand_id' => 1, 'company_name'=>'HAPPY BAYS CAR WASH !', 'subtitle'=>'& Detail Centre', 'company_phone'=>'403-247-8338', 'company_email'=>'info@happybays.ca', 'website'=>'www.happybays.ca', 'header_message'=>'Book your next appointment online at happybays.ca', 'footer_message'=>'Thank you for choosing Happy Bays — we appreciate your business!', 'business_address'=>'4634 16 Ave NW Calgary, AB', 'gst_reg_no'=>'826201915RT0001','google_review_link'=>'https://g.page/r/CVa10A1-N_Z3EBM/review', 'created_at' => now(), 'jotform_id'=>'262869059119065'],
                ['id' => 2, 'mast_invoice_brand_id' => 2, 'company_name'=>'CALGARY CAR DETAILING', 'subtitle'=>'& Detail Centre', 'company_phone'=>'403-370-5050', 'company_email'=>'info@calgarycardetailing.ca', 'website'=>'www.calgarycardetailing.ca', 'header_message'=>'Book your next appointment online at calgarycardetailing.ca', 'footer_message'=>'Thank you for choosing Calgary Car Detailing!', 'business_address'=>'4634 16 Ave NW Calgary, AB', 'gst_reg_no'=>'826201915RT0001','google_review_link'=>'https://g.page/r/Cdo6CV1SzM-MEBM/review', 'created_at' => now(), 'jotform_id'=>'261780586106057'],
                ['id' => 3, 'mast_invoice_brand_id' => 3, 'company_name'=>'CALGARY WINDOW TINTING', 'subtitle'=>'PPF & Window Film Specialists', 'company_phone'=>'403-354-3120', 'company_email'=>'info@calgarywindowtinting.ca', 'website'=>'www.calgarywindowtinting.ca', 'header_message'=>'TINT, PPF & CERAMIC COATINGS', 'footer_message'=>'Thank you for choosing Calgary Window Tinting!', 'business_address'=>'4634 16 Ave NW Calgary, AB', 'gst_reg_no'=>'826201915RT0001','google_review_link'=>'https://g.page/r/CayUjr-M7a3hEBM/review', 'created_at' => now(), 'jotform_id'=>'262787860917070'],
            ]);
        }

        //Insert data mast_colors
        if (!DB::table('mast_colors')->exists()) {
            DB::table('mast_colors')->insert([
                ['id' => 1, 'color_name' => 'Red', 'color_code'=>'#c8102e', 'status'=>1, 'created_at' => now()],
                ['id' => 2, 'color_name' => 'Yellow', 'color_code'=>'#f5c323', 'status'=>1, 'created_at' => now()],
                ['id' => 3, 'color_name' => 'Deepblue', 'color_code'=>'#1a2c5b', 'status'=>1, 'created_at' => now()],
                ['id' => 4, 'color_name' => 'Blue', 'color_code'=>'#3b82f6', 'status'=>1, 'created_at' => now()],
                ['id' => 5, 'color_name' => 'Orange', 'color_code'=>'#e8621f', 'status'=>1, 'created_at' => now()],
                ['id' => 6, 'color_name' => 'Green', 'color_code'=>'#16a34a', 'status'=>1, 'created_at' => now()],
                ['id' => 7, 'color_name' => 'Purple', 'color_code'=>'#7c3aed', 'status'=>1, 'created_at' => now()],
                ['id' => 8, 'color_name' => 'Gray', 'color_code'=>'#6b7280', 'status'=>1, 'created_at' => now()],
            ]);
        }
        
        //Status Master
        if(!DB::table('mast_appointment_statuses')->exists()){
            DB::table('mast_appointment_statuses')->insert([
                ['id' => 1, 'name' => 'Pending', 'color_code'=>'#bb4d00', 'status'=>1, 'created_at' => now()],                
                ['id' => 3, 'name' => 'Completed', 'color_code'=>'#007a55', 'status'=>1, 'created_at' => now()],
                ['id' => 4, 'name' => 'Cancelled', 'color_code'=>'#ff6467', 'status'=>1, 'created_at' => now()],                
            ]);
        }
        //Enable status active for all appointments
        DB::table('trans_appointment')->where('approve_status', 0)->update(['approve_status' => 1]);
        // DB::table('trans_appointment')->where('appt_status', 0)->update(['appt_status' => 1]);
        DB::table('trans_appointment')
        ->whereIn('appt_status', [1, 2])
        ->update([
            'appt_status' => DB::raw("
                CASE
                    WHEN appt_status = 2 THEN 4
                    WHEN appt_status = 1 THEN 3
                END
            "),
        ]);

        //Message Templates
        if(!DB::table('message_template_settings')->exists()){
            DB::table('message_template_settings')->insert([
                ['id' => 1, 'auto_booking_confirmation' => 1, 'auto_ready_for_pickup'=>1, 'booking_confirmation_text'=>'Your {service} appointment at {address} has been booked for {date} at {time}.', 'ready_for_pickup_text'=>'Your vehicle, {year} {make} {model}, is ready for pickup after {service} at {address}.', 'reminder_text'=>'Reminder: Your {vehicle} {service} appointment at {brand} is on {date} at {time}.', 'review_request_text'=>'Thank you for choosing {brand}! We would love your feedback: [review link]', 'feedback_request_text'=>'Hi {name}, thank you for choosing {brand}! We hope your recent {service} met your expectations. If you have any feedback or questions, feel free to reply to this message — we\'d love to hear from you.', 'feedback_autoreply_text'=>'Thank you for your feedback, {name}! We appreciate you taking the time to share your thoughts. We look forward to seeing you again!', 'created_at' => now()]                
            ]);
        }

        //Set Default Brand for Existing Appointments
        if(!DB::table('mast_default_brands')->exists()){
            DB::table('mast_default_brands')->insert([
                ['id' => 1, 'service_id' => 1, 'brand_id'=>2, 'created_at' => now()],
                ['id' => 2, 'service_id' => 2, 'brand_id'=>3, 'created_at' => now()],
                ['id' => 3, 'service_id' => 5, 'brand_id'=>3, 'created_at' => now()],
            ]);
        }

        //Update Invoice Brand
        $appointments = DB::table('trans_appointment')->get();
        if(!empty($appointments)){
            foreach($appointments as $appointment){
                if($appointment->mast_invoice_brand_id == 0 || $appointment->mast_invoice_brand_id == NULL){
                    if($appointment->appt_service_id)
                    {
                        $default_brand = DB::table('mast_default_brands')->where('service_id', $appointment->appt_service_id)->first();
                        DB::table('trans_appointment')->where('appt_id', $appointment->appt_id)->update(['mast_invoice_brand_id' => $default_brand->brand_id]);
                    }
                }
            }
        }

        //Insert mange_event_appointment data to manage_events table
        $events = DB::table('mange_event_appointment')->get();
        if(!empty($events)){
            foreach($events as $event){
                $service_id = $event->service_id;
                $services = explode(',', $service_id);
                foreach($services as $service){
                    if(!DB::table('manage_events')->where('month_letters', $event->month_letters)->where('month', $event->month)->where('year', $event->year)->where('service_id', $service)->exists()){
                        DB::table('manage_events')->insert([
                            'month_letters' => $event->month_letters,
                            'month' => $event->month,
                            'year' => $event->year,
                            'date' => $event->date,
                            'no_of_events' => $event->no_of_events,
                            'note' => $event->note,
                            'day' => $event->day,
                            'service_id' => $service,
                            'status' => $event->status,
                            'created_at' => $event->created_date
                        ]);
                    }
                }
            }
        }

        $this->call(MastPackagesSeeder::class);
    }
}

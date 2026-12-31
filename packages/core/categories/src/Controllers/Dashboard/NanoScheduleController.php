<?php

namespace Core\Categories\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Core\Orders\Services\NanoCatalog;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class NanoScheduleController extends Controller
{
    public function __construct(private NanoCatalog $catalog) {}

    public function index(Request $request)
    {
        $config=$this->catalog->settings();
        $services=$this->catalog->services($config,true);
        $key=$request->query('service',array_key_first($services));
        abort_unless(is_string($key) && isset($services[$key]),404);
        $schedule=$config['services'][$key];
        $title='فترات النانو';
        $ranges=array_map(function ($range) {
            [$from,$to]=explode('-',$range);
            return compact('from','to');
        },$schedule['slots']);
        return view('categories::pages.category-date-times.nano',compact('title','services','key','schedule','ranges'));
    }

    public function save(Request $request)
    {
        $data=$request->validate([
            'service'=>'required|string',
            'days'=>'required|array|min:1|max:7',
            'days.*'=>'integer|distinct|between:0,6',
            'ranges'=>'required|array|min:1|max:48',
            'ranges.*.from'=>'required|date_format:H:i',
            'ranges.*.to'=>'required|date_format:H:i',
        ],['days.required'=>'اختر يوم عمل واحدًا على الأقل','ranges.required'=>'أضف فترة واحدة على الأقل']);
        $slots=[];
        $end=null;
        foreach (collect($data['ranges'])->sortBy('from') as $range) {
            if ($range['to'] <= $range['from'] || ($end && $range['from'] < $end)) {
                throw ValidationException::withMessages(['ranges'=>'يجب أن تنتهي كل فترة بعد بدايتها وألا تتداخل الفترات.']);
            }
            $slots[]=$range['from'].'-'.$range['to'];
            $end=$range['to'];
        }
        $key=$data['service'];
        $this->catalog->patchSettings(function ($config) use ($key,$slots,$data) {
            abort_unless(isset($config['services'][$key]),404);
            $config['services'][$key]['slots']=$slots;
            $config['services'][$key]['days']=array_values(array_map('intval',$data['days']));
            return $config;
        });
        return redirect()->route('dashboard.category-date-times.nano',['service'=>$key])->with('nano_saved','تم حفظ الأيام والفترات');
    }
}

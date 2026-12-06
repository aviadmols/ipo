<?php 

class ajax_get_month extends wpstack_ajax{
	
	public function filter($response,$data){

		global $theme;
		// If theme is null, redeclare it
		if(is_null($theme)){
			$theme = new wpstack_theme();
		}

		$response['content'] = '';
		
		$month = (isset($data['month'])) ? $data['month'] : date_i18n('m'); 
		$year = (isset($data['year'])) ? $data['year'] : date_i18n('Y'); 

		// Keep only valid numbers; anything else falls back to the current month/year.
		$month = (int) $month;
		$year = (int) $year;
		if($month < 1 || $month > 12) $month = (int) date_i18n('m');
		if($year < 2000 || $year > 2100) $year = (int) date_i18n('Y');

		// Pass the year too: without it every month was built in the current year,
		// so from January of next year the weekday names (and events) were wrong.
		$response['data']['content'] = $theme->get_part('calendar-horizontal',array('month'=>$month,'year'=>$year));
		$response['data']['rendered_date'] = date_i18n('M Y',strtotime('01-'.$month.'-'.$year));
		$response['data']['year'] = $year;
		$response['data']['month'] = $month;
		
		if(!isset($response['message'])){
			$response['message'] = '';
		}

 		$response['message'] .= 'requested month: ' . $month . ' and year: '.$year;
		
		return $response;		      
	}

	
}
$ajax_get_month = new ajax_get_month('ajax_get_month','get');


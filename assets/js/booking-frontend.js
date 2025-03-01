jQuery(document).ready(function($) {
    function loadAvailableSlots() {
        var service = $('#service').val();
        var date = $('#date').val();
        
        // Only perform AJAX if both service and date are selected
        if ( service && date ) {
            $.ajax({
                url: booking_plugin_ajax_object.ajax_url,
                type: 'POST',
                dataType: 'json',
                data: {
                    action: 'get_available_time_slots',
                    service: service,
                    date: date
                },
                success: function(response) {
                    var $timeSelect = $('#time');
                    $timeSelect.empty();
                    if ( response.success && response.data.length ) {
                        $.each(response.data, function(index, slot) {
                            $timeSelect.append($('<option>', { 
                                value: slot,
                                text : slot 
                            }));
                        });
                    } else {
                        $timeSelect.append($('<option>', { 
                            value: '',
                            text : 'Nincs elérhető időpont' 
                        }));
                    }
                    console.log('Available slots loaded:', response);
                },
                error: function(xhr, status, error) {
                    console.error('AJAX error:', error);
                }
            });
        }
    }

    $('#service, #date').on('change', loadAvailableSlots);
});

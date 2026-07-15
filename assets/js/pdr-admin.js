/* DR Polylang Domain Redirect – Admin JS */
jQuery( function ( $ ) {
    'use strict';

    // Aggiorna il badge Stato in tempo reale mentre si digita nel campo dominio
    $( '.dr-be-pdr-domain-input' ).on( 'input', function () {
        var $input  = $( this );
        var $row    = $input.closest( 'tr' );
        var $badge  = $row.find( '.dr-be-pdr-badge' );
        var val     = $input.val().trim();

        if ( val.length > 0 ) {
            $badge
                .removeClass( 'inactive' )
                .addClass( 'active' )
                .text( 'Attivo' );
            $row.removeClass( 'no-domain' ).addClass( 'has-domain' );
        } else {
            $badge
                .removeClass( 'active' )
                .addClass( 'inactive' )
                .text( 'Non configurato' );
            $row.removeClass( 'has-domain' ).addClass( 'no-domain' );
        }
    } );
} );

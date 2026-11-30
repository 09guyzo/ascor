/* Administration ASROC : bouton « Choisir un fichier » relié à la médiathèque WordPress. */
jQuery(function ($) {
  $(document).on('click', '.asroc-media', function (e) {
    e.preventDefault();
    var target = $('#' + $(this).data('target'));
    var frame = wp.media({ title: 'Choisir un fichier', button: { text: 'Utiliser ce fichier' }, multiple: false });
    frame.on('select', function () {
      var file = frame.state().get('selection').first().toJSON();
      target.val(file.url).trigger('change');
    });
    frame.open();
  });
});

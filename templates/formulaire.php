<?php
if (!defined('ABSPATH')) exit;
$efm_type = substr(get_page_template_slug(get_queried_object_id()), strlen('efm-form-'));
$efm_forms = efm_formulaires();
$efm_form = $efm_forms[$efm_type];
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
<style>
body.efm-page{margin:0;background:#f6efec;font-family:Manrope,system-ui,sans-serif;color:#2a1516}
#efmf *{box-sizing:border-box}
#efmf .haut{background:#2a0607;color:#fff;padding:20px}
#efmf .haut a{color:#f3c9b5;text-decoration:none;font-weight:700}
#efmf h1{max-width:720px;margin:16px auto 0;color:#fff;font-size:30px;line-height:1.2;text-transform:none}
#efmf .haut p{max-width:720px;margin:8px auto 0}
#efmf .haut div{max-width:720px;margin:0 auto}
#efmf form,#efmf .ok{max-width:752px;margin:0 auto;padding:16px}
#efmf section{background:#fff;border-radius:16px;padding:20px;margin-bottom:16px}
#efmf h2{margin:0 0 16px;font-size:20px;color:#5d0e0f;text-transform:none}
#efmf .champ{margin-bottom:16px}
#efmf label{display:block;font-weight:700;margin-bottom:6px;font-size:15px}
#efmf small{font-weight:400;color:#6d5a5a}
#efmf input,#efmf select,#efmf textarea{width:100%;min-height:48px;padding:10px 12px;border:1px solid #cbb9b6;border-radius:10px;font:inherit;background:#fff;color:#2a1516}
#efmf input[type=file]{border-style:dashed}
#efmf button{width:100%;min-height:54px;border:0;border-radius:12px;background:#5d0e0f;color:#fff;font:inherit;font-weight:700;cursor:pointer}
#efmf button:disabled{opacity:.6}
#efmf label.accord{display:flex;gap:12px;align-items:flex-start;font-weight:400;margin:0}
#efmf label.accord input{width:24px;height:24px;min-height:0;flex:none;accent-color:#5d0e0f}
#efmf label.accord a{color:#5d0e0f;text-decoration:underline}
#efmf .piege{position:absolute;left:-9999px}
#efmf .etat{margin:12px 0;font-weight:700}
#efmf .etat.erreur{color:#a30000}
#efmf progress{width:100%;height:10px;accent-color:#5d0e0f}
#efmf .ok{text-align:center}
</style>
</head>
<body <?php body_class('efm-page'); ?>>
<?php wp_body_open(); ?>
<main id="efmf">
<div class="haut">
  <div><a href="<?php echo esc_url(home_url('/')); ?>">← Retour à l’accueil</a></div>
  <h1><?php echo esc_html($efm_form['titre']); ?></h1>
  <p>0F de frais de dossier. Les champs marqués * sont obligatoires.</p>
</div>
<form data-type="<?php echo esc_attr($efm_type); ?>" data-api="<?php echo esc_url(rest_url('efm/v1/')); ?>">
<?php foreach ($efm_form['sections'] as $titre => $champs) : ?>
  <section>
    <h2><?php echo esc_html($titre); ?></h2>
    <?php foreach ($champs as $nom => $c) :
        $id = 'efm_' . $nom;
        $requis = $c[2] ? ' required' : '';
    ?>
    <div class="champ">
      <label for="<?php echo esc_attr($id); ?>"><?php echo esc_html($c[1]); ?><?php echo $c[2] ? ' *' : ''; ?><?php if ($c[0] === 'file') echo ' <small>(PDF, image, Word, Excel ; 20 Mo max.)</small>'; ?></label>
      <?php if ($c[0] === 'textarea') : ?>
        <textarea id="<?php echo esc_attr($id); ?>" name="<?php echo esc_attr($nom); ?>" rows="3" maxlength="2000"<?php echo $requis; ?>></textarea>
      <?php elseif ($c[0] === 'ouinon' || $c[0] === 'select') : ?>
        <select id="<?php echo esc_attr($id); ?>" name="<?php echo esc_attr($nom); ?>"<?php echo $requis; ?>>
          <option value="">Choisir…</option>
          <?php foreach (($c[0] === 'ouinon' ? ['Oui', 'Non'] : $c[3]) as $o) : ?><option><?php echo esc_html($o); ?></option><?php endforeach; ?>
        </select>
      <?php elseif ($c[0] === 'file') : ?>
        <input id="<?php echo esc_attr($id); ?>" name="<?php echo esc_attr($nom); ?>" type="file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx"<?php echo $requis; ?>>
      <?php else : ?>
        <input id="<?php echo esc_attr($id); ?>" name="<?php echo esc_attr($nom); ?>" type="<?php echo esc_attr($c[0]); ?>"<?php echo $c[0] === 'number' ? ' min="0" inputmode="numeric"' : ' maxlength="200"'; ?><?php echo $requis; ?>>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </section>
<?php endforeach; ?>
  <section><label class="accord"><input type="checkbox" name="accepte" required> <span>J’accepte les <a href="<?php echo esc_url(home_url('/conditions-generales-dutilisation/')); ?>" target="_blank" rel="noopener">conditions générales d’utilisation</a> et la <a href="<?php echo esc_url(home_url('/politique-de-confidentialite/')); ?>" target="_blank" rel="noopener">politique de confidentialité</a>. *</span></label></section>
  <input class="piege" type="text" name="site_web" tabindex="-1" autocomplete="off" aria-hidden="true">
  <progress value="0" max="1" hidden></progress>
  <p class="etat" role="status"></p>
  <button type="submit">Soumettre la demande</button>
</form>
<div class="ok" hidden>
  <section><h2>Demande bien reçue</h2><p>Votre numéro de dossier : <strong></strong></p><p>Conservez-le. Notre équipe vous recontactera.</p></section>
</div>
</main>
<script>
(function(){
var f=document.querySelector('#efmf form'),etat=f.querySelector('.etat'),barre=f.querySelector('progress'),btn=f.querySelector('button');
var dossier=null,envoyes={};
function dire(t,err){etat.textContent=t;etat.className='etat'+(err?' erreur':'');}
async function appel(route,corps,json){
  var r=await fetch(f.dataset.api+route,{method:'POST',credentials:'omit',headers:json?{'Content-Type':'application/json'}:{},body:json?JSON.stringify(corps):corps});
  var d=null;try{d=await r.json();}catch(e){}
  if(!r.ok||!d)throw new Error(d&&d.message?d.message:'Le serveur n’a pas répondu. Réessayez.');
  return d;
}
f.addEventListener('change',function(e){
  var i=e.target;
  if(i.type==='file'){delete envoyes[i.name];if(i.files[0]&&i.files[0].size>20971520){dire(i.files[0].name+' dépasse 20 Mo.',true);i.value='';}}
  else{dossier=null;envoyes={};}
});
f.addEventListener('submit',async function(e){
  e.preventDefault();btn.disabled=true;
  try{
    var champs={};
    f.querySelectorAll('input:not([type=file]):not([type=checkbox]):not(.piege),select,textarea').forEach(function(i){champs[i.name]=i.value;});
    if(!dossier){dire('Préparation du dossier…');dossier=await appel('demande',{type:f.dataset.type,champs:champs,accepte:f.accepte.checked,site_web:f.site_web.value},true);}
    var docs=Array.prototype.filter.call(f.querySelectorAll('input[type=file]'),function(i){return i.files.length;});
    barre.hidden=false;barre.max=docs.length||1;
    for(var n=0;n<docs.length;n++){
      var i=docs[n];barre.value=n;
      if(envoyes[i.name])continue;
      dire('Envoi du document '+(n+1)+' sur '+docs.length+'… Gardez cette page ouverte.');
      var fd=new FormData();fd.append('id',dossier.id);fd.append('jeton',dossier.jeton);fd.append('champ',i.name);fd.append('fichier',i.files[0]);
      await appel('fichier',fd);envoyes[i.name]=true;
    }
    barre.value=barre.max;dire('Finalisation…');
    var res=await appel('valider',{id:dossier.id,jeton:dossier.jeton},true);
    var ok=document.querySelector('#efmf .ok');ok.querySelector('strong').textContent=res.reference;
    f.hidden=true;ok.hidden=false;window.scrollTo(0,0);
  }catch(err){dire(err.message+' Appuyez de nouveau pour reprendre.',true);btn.disabled=false;}
});
})();
</script>
<?php wp_footer(); ?>
</body>
</html>

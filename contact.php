<?php include("includes/header.php"); ?>
<div class="container">
    <h2>Nous contacter</h2>

    <div style="display:flex;gap:40px;flex-wrap:wrap;margin-top:20px;">

        <div style="flex:1;min-width:220px;">
            <h3>Informations</h3>
            <p>Province du Lomami<br>Republique Democratique du Congo</p>
            <p>Email : <a href="mailto:tshibangudieudo750@gmail.com">tshibangudieudo750@gmail.com</a></p>
            <p>Disponible du lundi au vendredi, 8h - 17h.</p>
        </div>

        <div style="flex:2;min-width:280px;">
            <div id="success-msg" style="display:none;" class="msg-success">
                Message envoye avec succes ! Nous vous repondrons bientot.
            </div>

            <form id="contact-form" action="https://formspree.io/f/xqeybdjq" method="POST" style="max-width:100%;margin:0;box-shadow:none;padding:0;background:none;">
                <input type="text" name="nom" placeholder="Votre nom" required style="width:100%;padding:10px;margin-bottom:10px;border:1px solid #ccc;border-radius:5px;font-size:14px;box-sizing:border-box;">
                <input type="email" name="email" placeholder="Votre email" required style="width:100%;padding:10px;margin-bottom:10px;border:1px solid #ccc;border-radius:5px;font-size:14px;box-sizing:border-box;">
                <input type="text" name="sujet" placeholder="Sujet" required style="width:100%;padding:10px;margin-bottom:10px;border:1px solid #ccc;border-radius:5px;font-size:14px;box-sizing:border-box;">
                <textarea name="message" placeholder="Votre message..." required style="width:100%;height:130px;padding:10px;margin-bottom:10px;border:1px solid #ccc;border-radius:5px;font-size:14px;box-sizing:border-box;resize:vertical;"></textarea>
                <input type="hidden" name="_replyto" value="tshibangudieudo750@gmail.com">
                <input type="hidden" name="_subject" value="Nouveau message - Lomami Tourisme">
                <button type="submit" style="width:100%;background:#27ae60;color:white;border:none;padding:12px;border-radius:5px;font-size:16px;cursor:pointer;">Envoyer le message</button>
            </form>
        </div>

    </div>
</div>

<script>
const form = document.getElementById('contact-form');
form.addEventListener('submit', async function(e){
    e.preventDefault();
    const btn = form.querySelector('button[type="submit"]');
    btn.textContent = 'Envoi en cours...';
    btn.disabled = true;
    const data = new FormData(form);
    const res = await fetch(form.action, {
        method: 'POST',
        body: data,
        headers: { 'Accept': 'application/json' }
    });
    if(res.ok){
        form.style.display = 'none';
        document.getElementById('success-msg').style.display = 'block';
    } else {
        btn.textContent = 'Envoyer le message';
        btn.disabled = false;
        alert('Erreur lors de l\'envoi. Veuillez reessayer.');
    }
});
</script>

<?php include("includes/footer.php"); ?>

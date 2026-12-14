<?php $__env->startSection('titre', 'Connexion'); ?>

<?php $__env->startSection('contenu'); ?>
    <h1>Connexion</h1>

    <form method="POST" action="/connexion">
        <?php echo csrf_field(); ?>
        <label for="login">Login</label>
        <input type="text" id="login" name="login" value="<?php echo e(old('login')); ?>" autofocus>

        <label for="password">Mot de passe</label>
        <input type="password" id="password" name="password">

        <button type="submit">Se connecter</button>
    </form>

    <?php $__errorArgs = ['login'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
        <div class="alerte alerte-erreur" style="margin-top:1rem"><?php echo e($message); ?></div>
    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.auth', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\ecole\L3\Base de données\groupe04\SQL et BACKEND\laratest\devis_factures\resources\views/connexion.blade.php ENDPATH**/ ?>
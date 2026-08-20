<?php

/**
 * Template Name: Course Guide
 */
    get_header();
?>



<div class="site-wrapper">
    <div class="kiin-container">

        <main class="page-aboutus">

            <?php include get_template_directory() . '/templates/parts/course-guide-nav.php';?>


               <section>


               

                <h2>個人でお申込みの方</h2>

             

                <p>
                    講座の申込には
                    <a href="<?php echo esc_url(home_url('/kiin-login-member')); ?>" class="kiin-btn kiin-btn--secondary kiin-btn--sm">ログイン</a>
                    してください。初めての方は
                    <a href="<?php echo esc_url(home_url('/register')); ?>" class="kiin-btn kiin-btn--secondary kiin-btn--sm">メンバー登録</a>
                    をお願いします。
                </p>








        <h2 style="padding-top: 2rem;">法人・団体でお申込みの方</h2>

          <div class="registration-container" style="padding-left: 2rem;">
                <h4>法人・団体のご担当者の方</h4>
                <p>
                    ご担当者の方で初めての方は、サインアップして、法人・団体コード（数字６桁）を取得してください。<br>
                    <a href="<?php echo esc_url(home_url('/corporate_registration')); ?>" class="kiin-btn kiin-btn--secondary kiin-btn--sm">法人・団体コードの取得</a>
                </p>
                <h4>法人・団体で受講される方</h4>
                <p>
                    法人・団体で受講される方の申込には
                    <a href="<?php echo esc_url(home_url('/kiin-login-member')); ?>" class="kiin-btn kiin-btn--secondary kiin-btn--sm">ログイン</a>
                    してください。初めての方は
                    <a href="<?php echo esc_url(home_url('/register')); ?>" class="kiin-btn kiin-btn--secondary kiin-btn--sm">メンバー登録</a>
                    をお願いします。メンバー登録の際に、参加区分は「法人」を選択し、法人・団体コード（数字６桁）を入力していただきます。（法人・団体コードは法人・団体ご担当者の方にご確認ください。）
                </p>



                </div>


            </section>





    </div>
</div>





<?php get_footer(); ?>
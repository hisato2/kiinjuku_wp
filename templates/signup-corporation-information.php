<?php
/**
 * Template Name: 法人申込インフォメーション
 */

get_header();
?>

<div class="site-wrapper">
    <div class="kiin-container">
        <main class="corporate-info-page">

            <h1>法人・団体でのお申込みについて</h1>

            <p class="intro-text">
                法人・団体として講義を受講される場合の流れをご案内いたします。<br>
                以下のステップに沿ってお手続きをお願いいたします。
            </p>

            <!-- ===== フロー説明 ===== -->
            <div class="flow-steps">

                <!-- STEP1 -->
                <section class="flow-step">
                    <div class="step-header">
                        <span class="step-number">STEP 1</span>
                        <h2>法人・団体担当者のご登録</h2>
                    </div>
                    <p>
                        法人・団体担当者様としてサインアップを行ってください。<br>
                        登録後、法人・団体専用の<strong>受講コード（数字6桁）</strong>が発行されます。
                    </p>
                </section>

                <!-- STEP2 -->
                <section class="flow-step">
                    <div class="step-header">
                        <span class="step-number">STEP 2</span>
                        <h2>受講生の登録</h2>
                    </div>
                    <p>
                        受講される方は個人登録を行ってください。<br>
                        その際に「法人・団体」を選択し、受講コードを入力します。
                    </p>
                </section>

                <!-- STEP3 -->
                <section class="flow-step">
                    <div class="step-header">
                        <span class="step-number">STEP 3</span>
                        <h2>講義の申込</h2>
                    </div>
                    <p>
                        受講者ごとに講義を選択し、お申込みください。
                    </p>
                </section>

                <!-- STEP4 -->
                <section class="flow-step">
                    <div class="step-header">
                        <span class="step-number">STEP 4</span>
                        <h2>お支払い・管理</h2>
                    </div>
                    <p>
                        受講料は法人・団体担当者様がまとめて管理・お支払いください。<br>
                        マイページより受講状況を確認できます。
                    </p>
                </section>

            </div>


            <!-- ===== あなたの追加ブロック（CTA系） ===== -->
            <section class="corporate-action">

                <h2 style="padding-top: 2rem;">法人・団体でお申込みの方</h2>

                <div class="registration-container" style="padding-left: 2rem;">

                    <h4>法人・団体のご担当者の方</h4>
                    <p>
                        ご担当者の方で初めての方は、サインアップして法人・団体コード（数字6桁）を取得してください。<br>
                        <a href="<?php echo esc_url(home_url('/corporate_registration')); ?>" class="kiin-btn kiin-btn--secondary kiin-btn--sm">
                            法人・団体コードの取得
                        </a>
                    </p>

                    <h4>法人・団体で受講される方</h4>
                    <p>
                        法人・団体で受講される方は
                        <a href="<?php echo esc_url(home_url('/kiin-login-member')); ?>" class="kiin-btn kiin-btn--secondary kiin-btn--sm">
                            ログイン
                        </a>
                        してください。初めての方は
                        <a href="<?php echo esc_url(home_url('/register')); ?>" class="kiin-btn kiin-btn--secondary kiin-btn--sm">
                            メンバー登録
                        </a>
                        をお願いします。<br>
                        登録時に「法人・団体」を選択し、法人・団体コード（数字6桁）を入力してください。
                    </p>

                </div>

            </section>

        </main>
    </div>
</div>

<style>


    body.page main, body.home main, body.single-post main {
        padding-left: 1rem;
        padding-right: 1rem;
        padding-top: 120px;
        padding-left: 0rem;
    }
    h1 {
    font-size: 30px;
    }


.corporate-info-page {
    max-width: 900px;
    margin: 0 auto;
}

.intro-text {
    margin-bottom: 2rem;
    line-height: 1.8;
}

.flow-steps {
    display: flex;
    flex-direction: column;
    gap: 2rem;
}

.flow-step {
    background: #fff;
    border-radius: 12px;
    padding: 1.5rem 1.8rem;
    box-shadow: 0 4px 12px rgba(0,0,0,0.06);
    border-left: 6px solid var(--congress-color3);
}

.step-header {
    display: flex;
    align-items: center;
    gap: 1rem;
    margin-bottom: 0.8rem;
}

.step-number {
    background: var(--congress-color3);
    color: #fff;
    font-weight: bold;
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 0.85rem;
}

.flow-step h2 {
    margin: 0;
    font-size: 1.2rem;
}

.flow-step p {
    margin: 0.5rem 0 0;
    line-height: 1.8;
}

.corporate-action {
    margin-top: 3rem;
}

.registration-container h4 {
    margin-top: 1.5rem;
}


@media (max-width: 600px) {
    body.page main, body.home main, body.single-post main {
        padding-left: 1rem;
        padding-right: 1rem;
        padding-top: 100px;
        padding-left: 0rem;
    }
    h1 {
    font-size: 20px;
    }
}



</style>

<span class="spacer-md"></span>

<?php get_footer(); ?>
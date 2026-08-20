<!-- <nav class="internal-menu" id="mypage-nav"> -->
<nav class="internal-menu" id="course-guide-nav">
    <ul>
        <?php
            $is_admin = $_SESSION['is_admin'] ?? 'No';
        $is_corporate = $_SESSION['is_corporate_contact'] ?? 'No';
        $is_instructor = $_SESSION['participation_type'] ?? 'No';
        if ($is_admin === 'Yes') {
            ?>
            <ul class="kiin_admin-menu">
                <li><a href="<?php echo home_url('/kiin-mypage');?>">管理者TOP</a></li>

                <li class="kiin_has-submenu">
                    <a href="#">入金管理</a>
                    <ul class="kiin_submenu">
                    <li><a href="<?php echo home_url('/admin-received-individual'); ?>">個人受講者</a></li>
                    <li><a href="<?php echo home_url('/admin-received-corporate');  ?>">法人受講者</a></li>
                    </ul>
                </li>



                <li><a href="<?php echo home_url('/notice-mail'); ?>">お知らせメール</a></li>

                <li><a href="<?php echo home_url('/course-learner'); ?>">講座毎受講者リスト</a></li>

                <li class="kiin_has-submenu">
                    <a href="#">塾生管理</a>
                    <ul class="kiin_submenu">
                    <li><a href="<?php echo home_url('/admin-learner-list');  ?>">登録者全員一覧</a></li>
                    <li><a href="<?php echo home_url('/corporate-list');  ?>">法人・団体担当者一覧</a></li>
                    </ul>
                </li>

                <li class="kiin_has-submenu">
                    <a href="#">講座管理</a>
                    <ul class="kiin_submenu">
                    <li><a href="<?php echo home_url('/course-questions'); ?>">受講理由</a></li>
                    <li><a href="<?php echo home_url('/course-list'); ?>">講座編集</a></li>
                    <li><a href="<?php echo home_url('/course-add'); ?>">新規登録</a></li>
                    <li><a href="<?php echo home_url('/zoom-url'); ?>">Zoomリンク</a></li>
                    </ul>
                </li>

                <li class="kiin_has-submenu">
                    <a href="#">講師管理</a>
                    <ul class="kiin_submenu">
                    <li><a href="<?php echo home_url('/manage-instructor'); ?>">講師編集</a></li>
                    </ul>
                </li>

                <li><a href="<?php echo home_url('/profile'); ?>">プロフィール</a></li>
            </ul>


            
        <?php } elseif ($is_corporate === 'Yes') { ?>
            <li>
                <a class="internal-link" href="<?php echo home_url('/kiin-mypage'); ?>"><span
                class="mypage-link-text">法人・団体担当者様TOP<svg class="mypage-arrow-icon" xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 48 48" width="16" height="16">
                    <polyline class="arrow-line" points="11.68 25.5 37.68 25.5 25.68 13.5" />
                </svg></span></a>
            </li>
            <li>
                <a class="internal-link" href="<?php echo home_url('/corporate_participant'); ?>"><span
                        class="mypage-link-text">参加予定者連絡<svg class="mypage-arrow-icon" xmlns="http://www.w3.org/2000/svg"
                            viewBox="0 0 48 48" width="16" height="16">
                            <polyline class="arrow-line" points="11.68 25.5 37.68 25.5 25.68 13.5" />
                        </svg></span></a>
            </li>

                        <li>
                <a class="internal-link" href="<?php echo home_url('/corporate_information'); ?>"><span
                        class="mypage-link-text">法人プロフィール<svg class="mypage-arrow-icon" xmlns="http://www.w3.org/2000/svg"
                            viewBox="0 0 48 48" width="16" height="16">
                            <polyline class="arrow-line" points="11.68 25.5 37.68 25.5 25.68 13.5" />
                        </svg></span></a>
            </li>

            <li>
                <a class="internal-link" href="javascript:history.back()"><span
                        class="mypage-link-text">前に戻る<svg class="mypage-arrow-icon" xmlns="http://www.w3.org/2000/svg"
                            viewBox="0 0 48 48" width="16" height="16">
                            <polyline class="arrow-line" points="11.68 25.5 37.68 25.5 25.68 13.5" />
                        </svg></span></a>
            </li>
        <?php } elseif ($is_instructor === 'instructor') { ?>
            <li>
                <a class="internal-link" href="<?php echo home_url('/kiin-mypage'); ?>"><span
                class="mypage-link-text">講師TOP<svg class="mypage-arrow-icon" xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 48 48" width="16" height="16">
                    <polyline class="arrow-line" points="11.68 25.5 37.68 25.5 25.68 13.5" />
                </svg></span></a>
            </li>

            <li>
                <a class="internal-link" href="<?php echo home_url('/course-edit-instructor'); ?>">
                    <span class="mypage-link-text">講義資料・課題登録
                        <svg class="mypage-arrow-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" width="16"
                            height="16">
                            <polyline class="arrow-line" points="11.68 25.5 37.68 25.5 25.68 13.5" />
                        </svg>
                    </span>
                </a>
            </li>


            <li>
                <a class="internal-link" href="<?php echo home_url('/kiin-participant-list'); ?>">
                    <span class="mypage-link-text">受講者リスト
                        <svg class="mypage-arrow-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" width="16"
                            height="16">
                            <polyline class="arrow-line" points="11.68 25.5 37.68 25.5 25.68 13.5" />
                        </svg>
                    </span>
                </a>
            </li>

   
            
            <li>
                <a class="internal-link" href="<?php echo home_url('/instructor_information'); ?>">
                    <span class="mypage-link-text">プロフィール
                        <svg class="mypage-arrow-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" width="16"
                            height="16">
                            <polyline class="arrow-line" points="11.68 25.5 37.68 25.5 25.68 13.5" />
                        </svg>
                    </span>
                </a>
            </li>
            
        <?php } else { ?>
                <li>
                    <a class="internal-link" href="<?php echo home_url('/kiin-mypage'); ?>">
                        <span class="link-text">マイページ</span>
                        <span class="link-icon">
                            <!-- <svg class="mypage-arrow-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" width="16" height="16">
                                <polyline class="arrow-line" points="11.68 25.5 37.68 25.5 25.68 13.5" />
                            </svg> -->
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48"><polyline points="30 21 24 27 18 21" /></svg>
                        </span>
                    </a>
                </li>
                <li>
                    <a class="internal-link" href="<?php echo home_url('/profile'); ?>">
                        <span class="link-text">プロフィール</span>
                        <span class="link-icon">
                            <!-- <svg class="mypage-arrow-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" width="16" height="16">
                                <polyline class="arrow-line" points="11.68 25.5 37.68 25.5 25.68 13.5" />
                            </svg> -->
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48"><polyline points="30 21 24 27 18 21" /></svg>
                        </span>
                    </a>
                </li>
                <!--
                <li>
                    <a class="internal-link" href="<?php echo home_url('/my-history'); ?>"><span
                        class="mypage-link-text">過去の履歴<svg class="mypage-arrow-icon" xmlns="http://www.w3.org/2000/svg"
                                viewBox="0 0 48 48" width="16" height="16">
                                <polyline class="arrow-line" points="11.68 25.5 37.68 25.5 25.68 13.5" />
                            </svg></span>
                    </a>
                </li>
                -->
                <li>
                    <a class="internal-link" href="javascript:history.back()">
                        <span class="link-text">前に戻る</span>
                        <span class="link-icon">
                            <!-- <svg class="mypage-arrow-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" width="16" height="16">
                                <polyline class="arrow-line" points="11.68 25.5 37.68 25.5 25.68 13.5" />
                            </svg> -->
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48"><polyline points="30 21 24 27 18 21" /></svg>
                        </span>
                    </a>
                </li>
        <?php } ?>
    </ul>
</nav>
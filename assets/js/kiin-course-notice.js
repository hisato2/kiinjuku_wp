function kiinSendCourseNotice(courseCode, noticeType) {

    fetch(kiinCourseNotice.ajaxUrl, {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded",
        },
        body:
            "action=kiin_send_course_notice_ajax" +
            "&course_code=" + encodeURIComponent(courseCode) +
            "&notice_type=" + encodeURIComponent(noticeType),
    })
    .then((response) => {
        console.log(response.status);
        return response.text();
    })
    .then((text) => {
        console.log(text);
        return JSON.parse(text);
    })
    .then((data) => {
        console.log(data);

        if (data.success) {
            alert("通知メールを送信しました");
        } else {
            alert(data.data || "通知メール送信に失敗しました");
        }
    })
    .catch((error) => {
        console.error(error);
        alert("Ajax通信エラー");
    });

}
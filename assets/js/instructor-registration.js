document.addEventListener('DOMContentLoaded', function(){

    console.log("instructor-registration.js loaded");

    const yearInput = document.getElementById('academic_year');
    const select = document.getElementById('course_select');

    if(!yearInput || !select){
        console.log("対象要素が見つかりません");
        return;
    }

    let courseData = [];

    yearInput.addEventListener('change', function(){

        console.log("選択年度:", yearInput.value);

        select.disabled = true;
        select.innerHTML = '<option>読込中...</option>';

        fetch(ajax_object.ajax_url + '?action=get_courses_by_year&year=' + yearInput.value)
        .then(res => res.json())
        .then(data => {

            console.log("AJAX結果:", data);

            if(data.success && data.data.length > 0){

                courseData = data.data;
                select.innerHTML = '<option value="">選択してください</option>';

                courseData.forEach((c, i)=>{
                    select.innerHTML += `<option value="${i}">
                        ${c.code} - ${c.title}
                    </option>`;
                });

                select.disabled = false;

            } else {
                select.innerHTML = '<option>該当コースなし</option>';
            }

        })
        .catch(err => {
            console.error("AJAXエラー:", err);
        });

    });

});
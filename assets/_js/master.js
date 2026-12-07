/*-------------------------------------------*/
/*	snsCount
/*-------------------------------------------*/
((window, document, parent_class) => {
	window.addEventListener('load', () => {
		if(!vkExOpt.entry_count) {
			return
		}
		let elements = document.getElementsByClassName('veu_count_sns_hb')
		let fb_elements = document.getElementsByClassName('veu_count_sns_fb');

		// はてなと Facebook は、それぞれの件数欄の有無（Facebook は件数取得の設定も）で別々に判定する
		// （はてなのボタンを非表示にすると Facebook の件数も取得されなかった不具合への対応）
		// Hatena and Facebook are checked separately by their own count elements ( and, for Facebook, its count setting )
		// ( fixes Facebook counts not being fetched when the Hatena button is hidden ).
		const should_fetch_hatena = elements.length > 0
		const should_fetch_facebook = vkExOpt.facebook_count_enable && fb_elements.length > 0
		if (!should_fetch_hatena && !should_fetch_facebook) {
			return
		}
		let param = (vkExOpt.entry_from_post)? {
				method: 'POST',
				headers: {
					"Content-Type": "application/json; charset=utf-8"
				},
				body: '{"linkurl": "'+ location.href +'"}'
			}: { method: 'GET' }

		// Avoiding Apache config "AllowEncodedSlashes" option issue
		let location_href_replaceslashes = location.href.replace(/\//g, '-#-');

		// hatena
		if (should_fetch_hatena) {
			fetch(
				(vkExOpt.entry_from_post)? vkExOpt.hatena_entry : vkExOpt.hatena_entry + encodeURIComponent(location_href_replaceslashes),
				param
			).then((r)=>{
				if (r.ok) {
					r.json().then((body)=>{
						if (body.count === undefined) {
							return
						}
						Array.prototype.forEach.call(
							elements,
							(elm) => elm.textContent = body.count
						)

					})
				}
			})
			.catch((x)=>{})
		}

		// facebook
		if (should_fetch_facebook) {
			fetch(
				(vkExOpt.entry_from_post)? vkExOpt.facebook_entry : vkExOpt.facebook_entry + encodeURIComponent(location_href_replaceslashes),
				param
			).then((r)=>{
				if (r.ok) {
					r.json().then((body)=>{
						if (body.count === undefined) {
							return
						}
						Array.prototype.forEach.call(
							fb_elements,
							(elm) => elm.textContent = body.count
						)
					})
				}
			})
			.catch((x)=>{})
		}

	}, false)

})(window, document, 'veu_socialSet');

const taxonomyWidgetAll = document.querySelectorAll('.veu_widget_taxonmomy');
if (taxonomyWidgetAll.length) {
	taxonomyWidgetAll.forEach((taxonomyWidget) => {
		taxonomyWidget.addEventListener('change', () => {

			taxName = taxonomyWidget.name;
			taxValue = taxonomyWidget.value;
			if (taxValue !== '') {
				document.location.href = vkExOpt.homeUrl + '/?' + taxName + '=' + taxValue;
			}
			
		});
	});		
};
<template>
  <div class="p-5">
    <h5 class="setting">挿入画像</h5>

    <form @submit="onUpload">
      <div class="w-100 px-4 d-flex">
        <input id="fileInput" type="file" class="w-100">
        <button class="btn btn-sm btn-secondary">UPLOAD</button>
      </div>
    </form>

    <div v-for="Item in List" style="border:1px gray solid;border-radius: 6px;margin:6px;">
      <div class="w-100 p-2 d-flex">
        <div class="w-25 p-2" style="">
          <img :src="Item.url" class="w-100" style="background-color: gray;">
        </div>
        <div class="w-50 justify-content-end">
          <button class="btn btn-sm btn-secondary" :id="'print-'+Item.id" @click="onClickPrint">≪ {{ Item.id }}</button>
          {{ Item.origin }}<br>
          <div class="w-100 text-end">
            <button class="btn btn-sm btn-danger" :id="'delete-'+Item.id" @click="onClickDelete">削除</button>
          </div>
        </div>
      </div>
    </div>


  </div>
</template>

<script>
export default {
  props: ['id'],
  data() {
    return {
      List: [],
      textContent: '',
      message: '',
    }
  },
  mounted() {
    console.log('MOUNTED', this)

    this.requestList()


  },
  computed: {},
  methods: {
    /**
     *
     * @param event
     * @returns {Promise<void>}
     */
    onUpload: async function (event) {
      // 1. 画面遷移（デフォルトのフォーム送信）を防止
      event.preventDefault();

      const fileInput = document.getElementById('fileInput');

      if (fileInput.files.length === 0) return;

      // 2. FormDataにファイルを追加
      const formData = new FormData();
      formData.append('id', this.id);
      formData.append('mode', 'upload');
      formData.append('file', fileInput.files[0]);

      this.textContent = 'アップロード中...';

      try {
        // 3. fetch APIで非同期送信
        const response = await fetch('/cms/topic/_image', {
          method: 'POST',
          body: formData,
          // 注意: Content-Typeヘッダは手動で指定しない（ブラウザが自動でboundaryを付与するため）
        });

        if (!response.ok) {
          throw new Error(`HTTPエラー: ${response.status}`);
        }

        let result = await response.json();

        this.textContent = 'アップロード完了！';

      } catch (error) {
        this.textContent = 'エラーが発生しました。';
        console.error('アップロード失敗:', error);
      }

    },
    /**
     *
     * @param event
     */
    onClickDelete: function (event) {
      let id = event.target.getAttribute('id');
      let image_id = id.split('-')[1];

      postJsonRequest('/cms/topic/_image.php', {mode: 'delete', id: this.id, delete_image_id: image_id}).then((response) => {
        console.log(response);
        this.List = response.List;
      })
    },
    /**
     *
     * @param event
     */
    onClickPrint: function (event) {
      let id = event.target.getAttribute('id');
      let image_id = id.split('-')[0];


    },
    /**
     *
     * @param event
     */
    requestList: function (event) {
      postJsonRequest('/cms/topic/_image.php', {mode: 'request', id: this.id}).then((response) => {
        console.log(response);
        this.List = response.List;
      })
    }
  },
}
</script>
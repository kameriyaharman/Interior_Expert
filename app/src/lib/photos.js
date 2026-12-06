import { Platform } from 'react-native';
import * as ImagePicker from 'expo-image-picker';

/** Take a photo with the camera (falls back to gallery on web or if camera is denied). */
export async function takePhoto() {
  if (Platform.OS !== 'web') {
    const perm = await ImagePicker.requestCameraPermissionsAsync();
    if (perm.granted) {
      const r = await ImagePicker.launchCameraAsync({ mediaTypes: ['images'], quality: 0.6 });
      return r.canceled ? null : r.assets[0];
    }
  }
  const r = await ImagePicker.launchImageLibraryAsync({ mediaTypes: ['images'], quality: 0.6 });
  return r.canceled ? null : r.assets[0];
}

/** Pick one or more photos from the gallery. */
export async function pickPhotos(multiple = true) {
  const r = await ImagePicker.launchImageLibraryAsync({ mediaTypes: ['images'], quality: 0.6, allowsMultipleSelection: multiple, selectionLimit: 10 });
  return r.canceled ? [] : r.assets;
}

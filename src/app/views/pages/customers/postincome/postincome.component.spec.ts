import { ComponentFixture, TestBed } from '@angular/core/testing';

import { PostincomeComponent } from './postincome.component';

describe('PostincomeComponent', () => {
  let component: PostincomeComponent;
  let fixture: ComponentFixture<PostincomeComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ PostincomeComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(PostincomeComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
